<?php

namespace App\Http\Controllers;

use App\Mail\MobileOtpResetPasswordMail;
use App\Models\Akun;
use App\Models\SystemSetting;
use App\Models\UserMobile;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class MobileOtpPasswordController extends Controller
{
    private const MAX_SEND_ATTEMPTS = 3;
    private const SEND_DECAY_SECONDS = 300;
    private const MAX_VERIFY_ATTEMPTS = 5;
    private const VERIFY_DECAY_SECONDS = 300;
    private const RESET_TOKEN_MINUTES = 10;

    /**
     * Langkah 1: Kirim OTP 6 digit ke alamat email Gmail akun mobile terdaftar.
     */
    public function sendOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $email = strtolower(trim($validated['email']));
        $sendKey = 'mobile-otp-send:' . $email . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($sendKey, self::MAX_SEND_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($sendKey);

            return response()->json([
                'success' => false,
                'message' => "Terlalu banyak permintaan kode OTP. Coba lagi dalam {$seconds} detik.",
            ], 429);
        }

        $user = UserMobile::whereRaw('LOWER(email) = ?', [$email])->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Email tidak terdaftar pada akun aplikasi mobile.',
            ], 404);
        }

        if (! in_array($user->role, Akun::MOBILE_ROLES, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun pengelola web tidak dapat mereset kata sandi melalui aplikasi mobile.',
            ], 403);
        }

        if ($user->is_active === false) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.',
            ], 403);
        }

        $minutes = max(1, (int) SystemSetting::get('otp_expiry_minutes', 5));
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->forceFill([
            'otp' => Hash::make($otp),
            'otp_expiry' => Carbon::now()->addMinutes($minutes),
            'otp_reset_token' => null,
            'otp_reset_token_expiry' => null,
        ])->save();

        try {
            Mail::to($user->email)->send(new MobileOtpResetPasswordMail(
                nama: $user->nama ?: 'Pengguna SENTRA',
                otp: $otp,
                expiryMinutes: $minutes,
            ));
        } catch (\Throwable $e) {
            // Rollback OTP agar tidak ada kode aktif jika email gagal terkirim.
            $user->forceFill([
                'otp' => null,
                'otp_expiry' => null,
            ])->save();

            Log::error('Gagal mengirim email OTP reset kata sandi mobile.', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim kode OTP ke email Anda. Periksa konfigurasi email server atau coba beberapa saat lagi.',
            ], 500);
        }

        RateLimiter::hit($sendKey, self::SEND_DECAY_SECONDS);
        RateLimiter::clear('mobile-otp-verify:' . $email);

        $message = "Kode OTP 6 digit telah dikirim ke {$email} (berlaku {$minutes} menit).";
        if (app()->environment('local') && config('mail.default') === 'log') {
            $message .= ' Mode pengembangan: kode OTP tercatat di storage/logs/laravel.log.';
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'expires_in_seconds' => $minutes * 60,
        ]);
    }

    /**
     * Langkah 2: Verifikasi OTP 6 digit dan terbitkan reset_token sekali pakai.
     */
    public function verifyOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
            'otp' => ['required', 'digits:6'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 digit angka.',
        ]);

        $email = strtolower(trim($validated['email']));
        $verifyKey = 'mobile-otp-verify:' . $email;

        if (RateLimiter::tooManyAttempts($verifyKey, self::MAX_VERIFY_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($verifyKey);

            return response()->json([
                'success' => false,
                'message' => "Terlalu banyak percobaan OTP salah. Minta kode OTP baru atau coba lagi dalam {$seconds} detik.",
            ], 429);
        }

        $user = UserMobile::whereRaw('LOWER(email) = ?', [$email])
            ->whereIn('role', Akun::MOBILE_ROLES)
            ->where('is_active', true)
            ->first();

        $otpValid = $user
            && ! empty($user->otp)
            && $user->otp_expiry !== null
            && Carbon::now()->lessThanOrEqualTo(Carbon::parse($user->otp_expiry))
            && Hash::check($validated['otp'], (string) $user->otp);

        if (! $otpValid) {
            RateLimiter::hit($verifyKey, self::VERIFY_DECAY_SECONDS);

            return response()->json([
                'success' => false,
                'message' => 'Kode OTP tidak valid atau sudah kedaluwarsa.',
            ], 422);
        }

        $rawResetToken = Str::random(64);
        $user->forceFill([
            'otp' => null,
            'otp_expiry' => null,
            'otp_reset_token' => hash('sha256', $rawResetToken),
            'otp_reset_token_expiry' => Carbon::now()->addMinutes(self::RESET_TOKEN_MINUTES),
        ])->save();

        RateLimiter::clear($verifyKey);

        return response()->json([
            'success' => true,
            'message' => 'Kode OTP berhasil diverifikasi. Silakan buat kata sandi baru.',
            'reset_token' => $rawResetToken,
            'expires_in_seconds' => self::RESET_TOKEN_MINUTES * 60,
        ]);
    }

    /**
     * Langkah 3: Simpan kata sandi baru dengan reset_token dan cabut semua token Sanctum lama.
     */
    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
            'reset_token' => ['required', 'string', 'min:32'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'reset_token.required' => 'Token reset tidak ditemukan. Ulangi verifikasi OTP.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = UserMobile::whereRaw('LOWER(email) = ?', [$email])
            ->whereIn('role', Akun::MOBILE_ROLES)
            ->where('is_active', true)
            ->first();

        $tokenHash = hash('sha256', $validated['reset_token']);
        $tokenValid = $user
            && ! empty($user->otp_reset_token)
            && $user->otp_reset_token_expiry !== null
            && Carbon::now()->lessThanOrEqualTo(Carbon::parse($user->otp_reset_token_expiry))
            && hash_equals((string) $user->otp_reset_token, $tokenHash);

        if (! $tokenValid) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi reset kata sandi tidak valid atau sudah kedaluwarsa. Silakan minta OTP ulang.',
            ], 422);
        }

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'has_password' => true,
            'otp' => null,
            'otp_expiry' => null,
            'otp_reset_token' => null,
            'otp_reset_token_expiry' => null,
        ])->save();

        // Cabut seluruh token Sanctum lama milik akun ini agar perangkat lain keluar otomatis.
        DB::table('personal_access_tokens')
            ->whereIn('tokenable_type', [UserMobile::class, Akun::class])
            ->where('tokenable_id', $user->getKey())
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru Anda.',
        ]);
    }
}
