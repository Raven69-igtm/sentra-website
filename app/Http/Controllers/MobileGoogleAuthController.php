<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\UserMobile;
use App\Services\GoogleTokenVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MobileGoogleAuthController extends Controller
{
    public const REGISTER_TOKEN_CACHE_PREFIX = 'mobile_google_reg:';
    public const REGISTER_TOKEN_TTL_MINUTES = 15;

    /**
     * Strict Login Google untuk aplikasi mobile (Opsi 1A):
     * - Hanya mengizinkan akun mobile (role = user) yang SUDAH terdaftar di tabel `akun`.
     * - Bila Gmail belum terdaftar, menolak dengan HTTP 404 (ACCOUNT_NOT_REGISTERED)
     *   disertai data pra-isi + google_register_token sekali pakai (berlaku 15 menit)
     *   agar pengguna melengkapi pendaftaran terlebih dahulu.
     */
    public function loginWithGoogle(Request $request, GoogleTokenVerifier $verifier)
    {
        $validated = $request->validate([
            'access_token' => ['nullable', 'string', 'required_without:id_token'],
            'id_token' => ['nullable', 'string', 'required_without:access_token'],
        ], [
            'access_token.required_without' => 'Token Google wajib dikirim.',
            'id_token.required_without' => 'Token Google wajib dikirim.',
        ]);

        try {
            $google = $verifier->verify(
                $validated['access_token'] ?? null,
                $validated['id_token'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 401);
        } catch (\Throwable $e) {
            Log::error('Gagal verifikasi login Google mobile: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal memverifikasi akun Google. Silakan coba lagi.',
            ], 502);
        }

        $email = $google['email'];
        $googleId = $google['google_id'];

        $user = UserMobile::where('google_id', $googleId)
            ->orWhereRaw('LOWER(email) = ?', [$email])
            ->first();

        if (! $user) {
            $rawRegisterToken = Str::random(64);
            $nama = trim($google['name']) !== ''
                ? Str::limit(trim($google['name']), 50, '')
                : Str::limit(Str::before($email, '@'), 50, '');

            Cache::put(
                self::REGISTER_TOKEN_CACHE_PREFIX . hash('sha256', $rawRegisterToken),
                [
                    'google_id' => $googleId,
                    'email' => $email,
                    'nama' => $nama,
                    'avatar' => $google['avatar'],
                ],
                now()->addMinutes(self::REGISTER_TOKEN_TTL_MINUTES)
            );

            return response()->json([
                'success' => false,
                'error_code' => 'ACCOUNT_NOT_REGISTERED',
                'message' => "Akun Google ({$email}) belum terdaftar di SENTRA. Silakan lengkapi pendaftaran terlebih dahulu.",
                'prefill' => [
                    'nama' => $nama,
                    'email' => $email,
                    'avatar' => $google['avatar'],
                ],
                'google_register_token' => $rawRegisterToken,
                'expires_in_seconds' => self::REGISTER_TOKEN_TTL_MINUTES * 60,
            ], 404);
        }

        // Batas tegas role Web Admin vs Mobile: admin web tidak boleh login lewat mobile.
        if (! in_array($user->role, Akun::MOBILE_ROLES, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini terdaftar sebagai pengelola web dan tidak dapat masuk lewat aplikasi mobile.',
            ], 403);
        }

        if ($user->is_active === false) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Anda sedang dinonaktifkan. Silakan hubungi administrator.',
            ], 403);
        }

        // Kepemilikan Gmail sudah terverifikasi oleh Google: tautkan google_id & verifikasi email otomatis.
        $user->forceFill([
            'google_id' => $googleId,
            'email' => $email,
            'avatar' => $google['avatar'] ?: $user->avatar,
            'email_verified_at' => $user->email_verified_at ?? now(),
            'otp' => null,
            'otp_expiry' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $token = $user->createToken('mobile', ['mobile'])->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login Google berhasil',
            'user' => $user->fresh(),
            'token' => $token,
            'is_new_user' => false,
            'needs_profile_completion' => empty($user->notelp),
        ]);
    }

    /**
     * Menautkan akun Google ke akun mobile yang sedang login (dari menu Keamanan Akun di Profil).
     */
    public function linkGoogleAccount(Request $request, GoogleTokenVerifier $verifier)
    {
        $authUser = $request->user('sanctum');
        if (! $authUser instanceof UserMobile || ! in_array($authUser->role, Akun::MOBILE_ROLES, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak terautentikasi.',
            ], 401);
        }

        $validated = $request->validate([
            'access_token' => ['nullable', 'string', 'required_without:id_token'],
            'id_token' => ['nullable', 'string', 'required_without:access_token'],
        ], [
            'access_token.required_without' => 'Token Google wajib dikirim.',
            'id_token.required_without' => 'Token Google wajib dikirim.',
        ]);

        try {
            $google = $verifier->verify(
                $validated['access_token'] ?? null,
                $validated['id_token'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 401);
        } catch (\Throwable $e) {
            Log::error('Gagal menautkan akun Google mobile: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal memverifikasi akun Google. Silakan coba lagi.',
            ], 502);
        }

        $conflict = UserMobile::where('id_akun', '!=', $authUser->getKey())
            ->where(function ($query) use ($google) {
                $query->where('google_id', $google['google_id'])
                    ->orWhereRaw('LOWER(email) = ?', [$google['email']]);
            })
            ->exists();

        if ($conflict) {
            return response()->json([
                'success' => false,
                'message' => 'Akun Google ini sudah terhubung dengan akun SENTRA lain.',
            ], 409);
        }

        $authUser->forceFill([
            'google_id' => $google['google_id'],
            'email' => $google['email'],
            'avatar' => $google['avatar'] ?: $authUser->avatar,
            'email_verified_at' => now(),
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Akun Google berhasil ditautkan ke profil Anda.',
            'user' => $authUser->fresh(),
        ]);
    }
}
