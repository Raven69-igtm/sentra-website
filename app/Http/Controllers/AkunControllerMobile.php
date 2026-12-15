<?php

namespace App\Http\Controllers;

use App\Mail\MobileEmailVerificationOtpMail;
use App\Models\Akun;
use App\Models\SystemSetting;
use App\Models\UserMobile;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AkunControllerMobile extends Controller
{
    private const MAX_LOGIN_ATTEMPTS = 5;
    private const LOGIN_DECAY_SECONDS = 300;
    private const MAX_REG_OTP_SEND = 3;
    private const MAX_REG_OTP_VERIFY = 5;
    private const REG_OTP_DECAY_SECONDS = 300;

    // Ambil semua akun (hanya field non-sensitif)
    public function index()
    {
        $data = DB::table('akun')
            ->select([
                'id_akun',
                'nama',
                'notelp',
                'email',
                'jenis_kelamin',
                'alamat',
                'role',
                'is_active',
                'created_at',
                'updated_at',
            ])
            ->get();

        return response()->json($data);
    }

    /**
     * Login mobile fleksibel (Nomor Telepon ATAU Email + Kata Sandi)
     * dengan proteksi brute-force (5x gagal -> kunci 5 menit), pengecekan
     * verifikasi email OTP untuk pendaftar baru, serta pencatatan last_login.
     */
    public function login(Request $request)
    {
        $request->validate([
            'identifier' => ['nullable', 'string', 'max:100', 'required_without:notelp'],
            'notelp' => ['nullable', 'string', 'max:100', 'required_without:identifier'],
            'password' => ['required', 'string'],
        ], [
            'identifier.required_without' => 'Nomor telepon atau email wajib diisi.',
            'notelp.required_without' => 'Nomor telepon atau email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $rawIdentifier = trim((string) ($request->input('identifier') ?? $request->input('notelp') ?? ''));
        $isEmail = filter_var($rawIdentifier, FILTER_VALIDATE_EMAIL) !== false;
        if (! $isEmail) {
            $cleanedPhone = preg_replace('/[\s\-\(\)\.]+/', '', $rawIdentifier) ?? $rawIdentifier;
            if (str_starts_with($cleanedPhone, '+62')) {
                $rawIdentifier = '0' . substr($cleanedPhone, 3);
            } elseif (str_starts_with($cleanedPhone, '62') && strlen($cleanedPhone) >= 10) {
                $rawIdentifier = '0' . substr($cleanedPhone, 2);
            } else {
                $rawIdentifier = $cleanedPhone;
            }
        }
        $normalizedKey = strtolower($rawIdentifier);
        $loginKey = 'mobile-login:' . $normalizedKey . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($loginKey, self::MAX_LOGIN_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($loginKey);

            return response()->json([
                'success' => false,
                'error_code' => 'LOGIN_LOCKED',
                'message' => "Terlalu banyak percobaan login gagal. Coba lagi dalam {$seconds} detik.",
                'retry_after_seconds' => $seconds,
            ], 429);
        }

        $query = UserMobile::whereIn('role', Akun::MOBILE_ROLES)
            ->where('is_active', true);

        if ($isEmail) {
            $query->whereRaw('LOWER(email) = ?', [$normalizedKey]);
        } else {
            $query->where('notelp', $rawIdentifier);
        }

        $user = $query->first();

        if ($user && $user->has_password === false) {
            return response()->json([
                'success' => false,
                'error_code' => 'PASSWORD_NOT_SET',
                'message' => 'Akun ini terdaftar menggunakan Google dan belum memiliki kata sandi SENTRA. Silakan masuk dengan Google atau atur kata sandi lewat Lupa Kata Sandi.',
            ], 403);
        }

        if (! $user || ! Hash::check((string) $request->input('password'), (string) $user->password)) {
            RateLimiter::hit($loginKey, self::LOGIN_DECAY_SECONDS);

            return response()->json([
                'success' => false,
                'message' => 'Nomor telepon/email atau kata sandi salah.',
            ], 401);
        }

        // Pendaftar manual baru dengan email yang masih memiliki OTP verifikasi aktif
        // wajib memverifikasi email sebelum dapat masuk.
        if (! empty($user->email) && $user->email_verified_at === null && ! empty($user->otp)) {
            return response()->json([
                'success' => false,
                'error_code' => 'EMAIL_NOT_VERIFIED',
                'email' => $user->email,
                'message' => 'Email Anda belum diverifikasi. Masukkan kode OTP 6 digit yang dikirim ke Gmail Anda.',
            ], 403);
        }

        RateLimiter::clear($loginKey);

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil',
            'user' => $user->fresh(),
            'token' => $user->createToken('mobile', ['mobile'])->plainTextToken,
        ]);
    }

    /**
     * Logout server-side: mencabut token Sanctum yang sedang digunakan.
     */
    public function logout(Request $request)
    {
        $authUser = $request->user('sanctum');
        if (! $authUser) {
            return response()->json(['message' => 'Tidak terautentikasi'], 401);
        }

        $currentToken = $authUser->currentAccessToken();
        if ($currentToken && method_exists($currentToken, 'delete')) {
            $currentToken->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar dari akun.',
        ]);
    }

    /**
     * Logout semua perangkat: mencabut seluruh token Sanctum milik akun ini.
     */
    public function logoutAll(Request $request)
    {
        $authUser = $request->user('sanctum');
        if (! $authUser) {
            return response()->json(['message' => 'Tidak terautentikasi'], 401);
        }

        DB::table('personal_access_tokens')
            ->whereIn('tokenable_type', [UserMobile::class, Akun::class])
            ->where('tokenable_id', $authUser->getKey())
            ->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar dari semua perangkat.',
        ]);
    }

    public function emergencyCheck(Request $request)
    {
        $data = $request->validate([
            'notelp' => 'required',
            'answer' => 'required',
        ]);

        $user = UserMobile::where('notelp', $data['notelp'])
            ->whereIn('role', Akun::MOBILE_ROLES)
            ->where('is_active', true)
            ->where('answquest', $data['answer'])
            ->first();

        if (! $user) {
            return response()->json(['message' => 'Jawaban tidak sesuai'], 400);
        }

        return response()->json(['message' => 'Verifikasi berhasil'], 200);
    }

    public function getEmergencyQuestion(Request $request)
    {
        $request->validate([
            'notelp' => 'required|string|max:15',
        ]);

        $akun = DB::table('akun')
            ->where('notelp', $request->notelp)
            ->whereIn('role', Akun::MOBILE_ROLES)
            ->where('is_active', true)
            ->select('emerquest')
            ->first();

        if (! $akun) {
            return response()->json([
                'success' => false,
                'message' => 'Nomor telepon tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'emerquest' => $akun->emerquest,
        ]);
    }

    // Login hanya dengan email tanpa verifikasi kredensial dinonaktifkan demi keamanan.
    public function loginWithEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        return response()->json([
            'message' => 'Login menggunakan email tanpa verifikasi telah dinonaktifkan. Silakan masuk dengan nomor telepon/email dan kata sandi.',
        ], 401);
    }

    // Validasi sesi biometrik memakai token Sanctum aktif (tidak boleh menerbitkan token hanya dari notelp).
    public function loginBiometric(Request $request)
    {
        $authUser = $request->user('sanctum');

        if (! $authUser) {
            return response()->json(['message' => 'Tidak terautentikasi'], 401);
        }

        if ($request->filled('notelp') && (string) $authUser->notelp !== (string) $request->notelp) {
            return response()->json(['message' => 'Nomor telepon tidak sesuai dengan sesi aktif'], 403);
        }

        return response()->json([
            'message' => 'Sesi biometrik valid',
            'user' => $authUser,
        ], 200);
    }

    /**
     * Pendaftaran akun mobile baru:
     * - Mendukung pendaftaran pra-isi terverifikasi Google (via google_register_token)
     *   yang langsung menautkan google_id, menandai email_verified_at, dan menerbitkan token Sanctum.
     * - Untuk pendaftaran manual dengan email, mengirim OTP 6 digit verifikasi ke Gmail
     *   dan mewajibkan verifikasi OTP sebelum dapat login.
     */
    public function register(Request $request)
    {
        $request->validate([
            'notelp' => 'required|string|max:15|unique:akun,notelp',
            'nama' => 'required|string|max:50',
            'email' => 'nullable|email|max:100|unique:akun,email',
            'password' => 'required_without:google_register_token|nullable|string|min:8',
            'emerquest' => 'nullable|string|max:100',
            'answquest' => 'nullable|string|max:100',
            'gender' => 'nullable|string|max:100',
            'alamat' => 'nullable|string|max:100',
            'google_register_token' => 'nullable|string|min:32',
        ], [
            'notelp.unique' => 'Nomor telepon sudah terdaftar.',
            'email.unique' => 'Alamat email sudah terdaftar pada akun lain.',
            'password.required_without' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $googleRegPayload = null;
        $googleCacheKey = null;
        if ($request->filled('google_register_token')) {
            $googleCacheKey = MobileGoogleAuthController::REGISTER_TOKEN_CACHE_PREFIX
                . hash('sha256', (string) $request->input('google_register_token'));
            $googleRegPayload = Cache::get($googleCacheKey);

            if (! is_array($googleRegPayload) || empty($googleRegPayload['google_id']) || empty($googleRegPayload['email'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi pendaftaran Google sudah kedaluwarsa. Silakan pilih akun Google kembali.',
                ], 422);
            }

            $alreadyUsed = DB::table('akun')
                ->where('google_id', $googleRegPayload['google_id'])
                ->orWhereRaw('LOWER(email) = ?', [strtolower((string) $googleRegPayload['email'])])
                ->exists();

            if ($alreadyUsed) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akun Google ini sudah terdaftar. Silakan langsung masuk.',
                ], 409);
            }
        }

        $emailNormalized = $googleRegPayload !== null
            ? strtolower(trim((string) $googleRegPayload['email']))
            : ($request->filled('email') ? strtolower(trim((string) $request->email)) : null);

        $requiresEmailVerification = $googleRegPayload === null && $emailNormalized !== null;
        $expiryMinutes = max(1, (int) SystemSetting::get('otp_expiry_minutes', 5));
        $rawOtp = $requiresEmailVerification
            ? str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT)
            : null;

        $hasPassword = $googleRegPayload === null || $request->filled('password');
        $rawPasswordToHash = $request->filled('password')
            ? (string) $request->password
            : Str::random(40);

        DB::beginTransaction();

        try {
            // Role tidak boleh ditentukan klien: akun mobile selalu dibuat sebagai 'user'.
            $newAccountId = DB::table('akun')->insertGetId([
                'notelp' => $request->notelp,
                'nama' => $request->nama,
                'email' => $emailNormalized,
                'google_id' => $googleRegPayload['google_id'] ?? null,
                'avatar' => $googleRegPayload['avatar'] ?? null,
                'email_verified_at' => $googleRegPayload !== null ? now() : null,
                'password' => Hash::make($rawPasswordToHash),
                'has_password' => $hasPassword,
                'role' => 'user',
                'is_active' => true,
                'emerquest' => $request->emerquest,
                'answquest' => $request->answquest,
                'jenis_kelamin' => $request->gender,
                'alamat' => $request->alamat,
                'otp' => $rawOtp !== null ? Hash::make($rawOtp) : null,
                'otp_expiry' => $rawOtp !== null ? Carbon::now()->addMinutes($expiryMinutes) : null,
                'last_login_at' => $googleRegPayload !== null ? now() : null,
                'last_login_ip' => $googleRegPayload !== null ? $request->ip() : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // Klaim seluruh laporan cepat milik akun guest (role guest atau id_akun = 3)
            // yang nomor telepon pelapornya (setelah dekripsi) cocok dengan pendaftar.
            $guestAccountIds = DB::table('akun')
                ->where('role', 'guest')
                ->orWhere('id_akun', 3)
                ->pluck('id_akun')
                ->all();

            $claimedIds = [];
            if (! empty($guestAccountIds)) {
                $guestReports = DB::table('laporan')
                    ->join('detail_pelapor', 'laporan.id_laporan', '=', 'detail_pelapor.id_laporan')
                    ->whereIn('laporan.id_akun', $guestAccountIds)
                    ->select('laporan.id_laporan', 'detail_pelapor.no_telp')
                    ->get();

                foreach ($guestReports as $row) {
                    $decryptedPhone = $row->no_telp;
                    try {
                        $decryptedPhone = Crypt::decryptString($row->no_telp);
                    } catch (\Throwable $e) {
                        // Nilai lama mungkin belum terenkripsi.
                    }

                    if ((string) $decryptedPhone === (string) $request->notelp) {
                        $claimedIds[] = $row->id_laporan;
                    }
                }

                if (! empty($claimedIds)) {
                    DB::table('laporan')
                        ->whereIn('id_laporan', $claimedIds)
                        ->update([
                            'id_akun' => $newAccountId,
                            'updated_at' => now(),
                        ]);

                    Log::info('Laporan guest diperbarui ke akun baru.', [
                        'id_akun' => $newAccountId,
                        'jumlah' => count($claimedIds),
                    ]);
                }
            }

            DB::commit();

            if ($googleCacheKey !== null) {
                Cache::forget($googleCacheKey);
                $createdUser = UserMobile::find($newAccountId);
                $token = $createdUser?->createToken('mobile', ['mobile'])->plainTextToken;

                return response()->json([
                    'success' => true,
                    'message' => 'Pendaftaran dengan Google berhasil. Selamat datang di SENTRA!',
                    'requires_email_verification' => false,
                    'user' => $createdUser,
                    'token' => $token,
                    'data' => [
                        'id_akun' => $newAccountId,
                        'laporan_updated' => ! empty($claimedIds),
                    ],
                ], 201);
            }

            if ($requiresEmailVerification && $rawOtp !== null) {
                $mailSent = true;
                try {
                    Mail::to($emailNormalized)->send(new MobileEmailVerificationOtpMail(
                        nama: (string) $request->nama,
                        otp: $rawOtp,
                        expiryMinutes: $expiryMinutes,
                    ));
                } catch (\Throwable $e) {
                    $mailSent = false;
                    Log::error('Gagal mengirim email OTP verifikasi pendaftaran mobile.', [
                        'email' => $emailNormalized,
                        'error' => $e->getMessage(),
                    ]);
                }

                $message = $mailSent
                    ? "Pendaftaran berhasil. Kode OTP 6 digit telah dikirim ke {$emailNormalized} untuk aktivasi akun."
                    : 'Akun berhasil dibuat, namun pengiriman OTP gagal sementara. Silakan tekan Kirim Ulang OTP.';

                return response()->json([
                    'success' => true,
                    'message' => $message,
                    'requires_email_verification' => true,
                    'email' => $emailNormalized,
                    'expires_in_seconds' => $expiryMinutes * 60,
                    'data' => [
                        'id_akun' => $newAccountId,
                        'laporan_updated' => ! empty($claimedIds),
                    ],
                ], 201);
            }

            return response()->json([
                'success' => true,
                'message' => 'Akun berhasil ditambahkan',
                'requires_email_verification' => false,
                'data' => [
                    'id_akun' => $newAccountId,
                    'laporan_updated' => ! empty($claimedIds),
                ],
            ], 201);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal membuat akun mobile: ' . $e->getMessage());

            return response()->json(array_filter([
                'success' => false,
                'message' => 'Gagal membuat akun.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], fn ($v) => $v !== null), 500);
        }
    }

    /**
     * Verifikasi OTP 6 digit aktivasi email pendaftaran baru & langsung terbitkan token Sanctum.
     */
    public function verifyRegisterEmailOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
            'otp' => ['required', 'digits:6'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 digit angka.',
        ]);

        $email = strtolower(trim($validated['email']));
        $verifyKey = 'mobile-reg-otp-verify:' . $email;

        if (RateLimiter::tooManyAttempts($verifyKey, self::MAX_REG_OTP_VERIFY)) {
            $seconds = RateLimiter::availableIn($verifyKey);

            return response()->json([
                'success' => false,
                'message' => "Terlalu banyak percobaan OTP salah. Minta kode baru atau coba lagi dalam {$seconds} detik.",
            ], 429);
        }

        $user = UserMobile::whereRaw('LOWER(email) = ?', [$email])
            ->whereIn('role', Akun::MOBILE_ROLES)
            ->where('is_active', true)
            ->first();

        if ($user && $user->email_verified_at !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Email akun ini sudah terverifikasi. Silakan langsung masuk.',
            ], 422);
        }

        $otpValid = $user
            && ! empty($user->otp)
            && $user->otp_expiry !== null
            && Carbon::now()->lessThanOrEqualTo(Carbon::parse($user->otp_expiry))
            && Hash::check($validated['otp'], (string) $user->otp);

        if (! $otpValid) {
            RateLimiter::hit($verifyKey, self::REG_OTP_DECAY_SECONDS);

            return response()->json([
                'success' => false,
                'message' => 'Kode OTP tidak valid atau sudah kedaluwarsa.',
            ], 422);
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'otp' => null,
            'otp_expiry' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        RateLimiter::clear($verifyKey);

        return response()->json([
            'success' => true,
            'message' => 'Email berhasil diverifikasi. Selamat datang di SENTRA!',
            'user' => $user->fresh(),
            'token' => $user->createToken('mobile', ['mobile'])->plainTextToken,
        ]);
    }

    /**
     * Kirim ulang OTP verifikasi email pendaftaran.
     */
    public function resendRegisterEmailOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:100'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
        ]);

        $email = strtolower(trim($validated['email']));
        $sendKey = 'mobile-reg-otp-send:' . $email . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($sendKey, self::MAX_REG_OTP_SEND)) {
            $seconds = RateLimiter::availableIn($sendKey);

            return response()->json([
                'success' => false,
                'message' => "Terlalu banyak permintaan kirim ulang OTP. Coba lagi dalam {$seconds} detik.",
            ], 429);
        }

        $user = UserMobile::whereRaw('LOWER(email) = ?', [$email])
            ->whereIn('role', Akun::MOBILE_ROLES)
            ->where('is_active', true)
            ->first();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Email tidak terdaftar pada aplikasi mobile.',
            ], 404);
        }

        if ($user->email_verified_at !== null) {
            return response()->json([
                'success' => false,
                'message' => 'Email akun ini sudah terverifikasi. Silakan langsung masuk.',
            ], 422);
        }

        $minutes = max(1, (int) SystemSetting::get('otp_expiry_minutes', 5));
        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->forceFill([
            'otp' => Hash::make($otp),
            'otp_expiry' => Carbon::now()->addMinutes($minutes),
        ])->save();

        try {
            Mail::to($user->email)->send(new MobileEmailVerificationOtpMail(
                nama: $user->nama ?: 'Pengguna SENTRA',
                otp: $otp,
                expiryMinutes: $minutes,
            ));
        } catch (\Throwable $e) {
            Log::error('Gagal kirim ulang OTP verifikasi pendaftaran mobile.', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim ulang kode OTP. Periksa koneksi email server atau coba lagi nanti.',
            ], 500);
        }

        RateLimiter::hit($sendKey, self::REG_OTP_DECAY_SECONDS);
        RateLimiter::clear('mobile-reg-otp-verify:' . $email);

        return response()->json([
            'success' => true,
            'message' => "Kode OTP verifikasi baru telah dikirim ke {$email} (berlaku {$minutes} menit).",
            'expires_in_seconds' => $minutes * 60,
        ]);
    }

    // Update akun
    public function update(Request $request, $id)
    {
        $authUser = $request->user('sanctum');

        if (! $authUser || (string) $authUser->getKey() !== (string) $id) {
            return response()->json(['message' => 'Anda tidak berhak mengubah akun ini'], 403);
        }

        $akun = DB::table('akun')->where('id_akun', $id)->first();
        if (! $akun) {
            return response()->json(['message' => 'Akun tidak ditemukan'], 404);
        }

        $request->validate([
            'notelp' => [
                'nullable',
                'string',
                'max:13',
                'regex:/^[0-9]{10,13}$/',
                Rule::unique('akun', 'notelp')->ignore($id, 'id_akun'),
            ],
            'nama' => 'nullable|string|max:50',
            'email' => ['nullable', 'email', 'max:100', Rule::unique('akun', 'email')->ignore($id, 'id_akun')],
            'jenis_kelamin' => 'nullable|string|max:100',
            'alamat' => 'nullable|string|max:100',
            'password' => 'nullable|string|min:8',
            'emerquest' => 'nullable|string|max:100',
            'answquest' => 'nullable|string|max:100',
        ], [
            'notelp.max' => 'Nomor telepon maksimal 13 digit.',
            'notelp.regex' => 'Nomor telepon harus terdiri dari 10–13 digit angka.',
            'notelp.unique' => 'Nomor telepon sudah digunakan akun lain.',
            'email.unique' => 'Alamat email sudah digunakan akun lain.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $emailNormalized = $request->filled('email')
            ? strtolower(trim((string) $request->email))
            : $akun->email;

        // Role tidak pernah diambil dari input klien agar tidak bisa
        // dinaikkan (privilege escalation) lewat endpoint mobile.
        DB::table('akun')->where('id_akun', $id)->update([
            'notelp' => $request->notelp ?? $akun->notelp,
            'nama' => $request->nama ?? $akun->nama,
            'email' => $emailNormalized,
            'jenis_kelamin' => $request->jenis_kelamin ?? $akun->jenis_kelamin,
            'alamat' => $request->alamat ?? $akun->alamat,
            'password' => $request->password ? Hash::make($request->password) : $akun->password,
            'emerquest' => $request->emerquest ?? $akun->emerquest,
            'answquest' => $request->answquest ?? $akun->answquest,
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Akun berhasil diperbarui']);
    }

    // Hapus akun
    public function delete(Request $request, $id)
    {
        $authUser = $request->user('sanctum');

        if (! $authUser || (string) $authUser->getKey() !== (string) $id) {
            return response()->json(['message' => 'Anda tidak berhak menghapus akun ini'], 403);
        }

        $akun = DB::table('akun')->where('id_akun', $id)->first();
        if (! $akun) {
            return response()->json(['message' => 'Akun tidak ditemukan'], 404);
        }

        // Cabut token sebelum akun dihapus.
        DB::table('personal_access_tokens')
            ->whereIn('tokenable_type', [UserMobile::class, Akun::class])
            ->where('tokenable_id', $akun->id_akun)
            ->delete();

        DB::table('akun')->where('id_akun', $id)->delete();

        return response()->json(['message' => 'Akun berhasil dihapus']);
    }

    // Fungsi untuk update nomor telepon setelah verifikasi jawabannya
    public function updatenomor(Request $request)
    {
        $request->validate([
            'notelp_lama' => 'required|string|max:15',
            'notelp_baru' => 'required|string|max:15|unique:akun,notelp',
            'answquest' => 'required|string|max:100',
        ]);

        $authUser = $request->user('sanctum');

        if (! $authUser) {
            return response()->json(['message' => 'Tidak terautentikasi'], 401);
        }

        if ((string) $authUser->notelp !== (string) $request->notelp_lama) {
            return response()->json(['message' => 'Anda tidak berhak mengubah nomor ini'], 403);
        }

        if ($authUser->answquest !== $request->answquest) {
            return response()->json(['message' => 'Jawaban pertanyaan darurat salah'], 401);
        }

        DB::table('akun')->where('id_akun', $authUser->getKey())->update([
            'notelp' => $request->notelp_baru,
            'updated_at' => now(),
        ]);

        return response()->json(['message' => 'Nomor telepon berhasil diperbarui']);
    }

    // Fungsi untuk update password (mendukung verifikasi sandi lama + pencabutan sesi lain)
    public function updatepassword(Request $request)
    {
        $request->validate([
            'notelp' => 'nullable|string|max:15',
            'current_password' => 'nullable|string',
            'password' => 'required|string|min:8',
            'password2' => 'required|string|min:8|same:password',
        ], [
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password2.same' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $authUser = $request->user('sanctum');

        if (! $authUser) {
            return response()->json(['message' => 'Tidak terautentikasi'], 401);
        }

        if ($request->filled('notelp') && (string) $authUser->notelp !== (string) $request->notelp) {
            return response()->json(['message' => 'Anda tidak berhak mengubah password akun ini'], 403);
        }

        $userHasPassword = $authUser->has_password !== false;
        if ($userHasPassword && $request->filled('current_password') && ! Hash::check((string) $request->current_password, (string) $authUser->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Kata sandi saat ini tidak sesuai.',
            ], 422);
        }

        DB::table('akun')->where('id_akun', $authUser->getKey())->update([
            'password' => Hash::make($request->password),
            'has_password' => true,
            'updated_at' => now(),
        ]);

        // Cabut token lain agar sesi lama tidak bisa dipakai lagi.
        $currentToken = $authUser->currentAccessToken();
        $tokens = DB::table('personal_access_tokens')
            ->whereIn('tokenable_type', [UserMobile::class, Akun::class])
            ->where('tokenable_id', $authUser->getKey());

        if ($currentToken && isset($currentToken->id)) {
            $tokens->where('id', '!=', $currentToken->id);
        }

        $tokens->delete();

        return response()->json([
            'success' => true,
            'message' => $userHasPassword
                ? 'Kata sandi berhasil diperbarui.'
                : 'Kata sandi SENTRA berhasil dibuat. Kini Anda juga dapat masuk dengan nomor telepon/email dan kata sandi.',
            'user' => $authUser->fresh(),
        ]);
    }
}
