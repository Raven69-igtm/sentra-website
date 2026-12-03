<?php

namespace Tests\Feature;

use App\Mail\MobileEmailVerificationOtpMail;
use App\Mail\MobileOtpResetPasswordMail;
use App\Models\Akun;
use App\Models\UserMobile;
use App\Services\GoogleTokenVerifier;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class MobileGoogleAndOtpAuthTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_strict_login_google_menolak_email_belum_terdaftar_lalu_daftar_dengan_token_praisi(): void
    {
        $email = 'google.baru.' . uniqid() . '@gmail.com';
        $googleId = 'gid-' . uniqid();
        $notelp = '0812' . random_int(10000000, 99999999);

        $mock = Mockery::mock(GoogleTokenVerifier::class);
        $mock->shouldReceive('verify')
            ->once()
            ->with('valid-access-token', null)
            ->andReturn([
                'google_id' => $googleId,
                'email' => $email,
                'name' => 'Pengguna Google Baru',
                'avatar' => 'https://lh3.googleusercontent.com/avatar.png',
                'email_verified' => true,
            ]);
        $this->app->instance(GoogleTokenVerifier::class, $mock);

        // 1. Strict Google Login: Gmail belum terdaftar WAJIB ditolak (404) & TIDAK membuat akun.
        $resp = $this->postJson('/api/auth/google', [
            'access_token' => 'valid-access-token',
        ])->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonPath('error_code', 'ACCOUNT_NOT_REGISTERED')
            ->assertJsonPath('prefill.email', $email)
            ->assertJsonPath('prefill.nama', 'Pengguna Google Baru');

        $this->assertDatabaseMissing('akun', ['email' => $email]);
        $regToken = $resp->json('google_register_token');
        $this->assertNotEmpty($regToken);

        // 2. Melengkapi pendaftaran dengan google_register_token TANPA password (Opsi B passwordless).
        $regResp = $this->postJson('/api/auth/register', [
            'notelp' => $notelp,
            'nama' => 'Pengguna Google Baru',
            'email' => $email,
            'gender' => 'Pria',
            'alamat' => 'Nganjuk',
            'google_register_token' => $regToken,
        ])->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('requires_email_verification', false)
            ->assertJsonPath('user.email', $email)
            ->assertJsonPath('user.role', 'user')
            ->assertJsonPath('user.has_password', false);

        $token = $regResp->json('token');
        $this->assertNotEmpty($token);

        $this->withToken($token)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('email', $email)
            ->assertJsonPath('has_password', false);

        $this->assertDatabaseHas('akun', [
            'email' => $email,
            'google_id' => $googleId,
            'role' => 'user',
            'has_password' => 0,
        ]);

        // 3. Login manual sebelum membuat sandi ditolak dengan 403 PASSWORD_NOT_SET.
        $this->postJson('/api/auth/login', [
            'identifier' => $email,
            'password' => 'Apapun123',
        ])->assertStatus(403)
            ->assertJsonPath('error_code', 'PASSWORD_NOT_SET');

        // 4. Membuat kata sandi pertama lewat Profil (tanpa current_password) mengaktifkan login manual.
        $this->withToken($token)
            ->postJson('/api/auth/ubahpassword', [
                'password' => 'SandiSentra123',
                'password2' => 'SandiSentra123',
            ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.has_password', true);

        $this->postJson('/api/auth/login', [
            'identifier' => $email,
            'password' => 'SandiSentra123',
        ])->assertOk()
            ->assertJsonPath('user.email', $email);
    }

    public function test_login_google_menautkan_akun_mobile_yang_sudah_ada_tanpa_duplikat(): void
    {
        $email = 'google.existing.' . uniqid() . '@gmail.com';
        $googleId = 'gid-link-' . uniqid();

        $existing = UserMobile::create([
            'notelp' => '0812' . random_int(10000000, 99999999),
            'nama' => 'Pelapor Lama',
            'email' => $email,
            'password' => Hash::make('Rahasia123!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $mock = Mockery::mock(GoogleTokenVerifier::class);
        $mock->shouldReceive('verify')->once()->andReturn([
            'google_id' => $googleId,
            'email' => $email,
            'name' => 'Pelapor Lama',
            'avatar' => null,
            'email_verified' => true,
        ]);
        $this->app->instance(GoogleTokenVerifier::class, $mock);

        $this->postJson('/api/auth/google', ['id_token' => 'fake-id-token'])
            ->assertOk()
            ->assertJsonPath('is_new_user', false)
            ->assertJsonPath('needs_profile_completion', false)
            ->assertJsonPath('user.id_akun', $existing->id_akun);

        $this->assertSame($googleId, $existing->fresh()->google_id);
        $this->assertNotNull($existing->fresh()->last_login_at);
    }

    public function test_login_google_menolak_akun_admin_web_dan_token_tidak_valid(): void
    {
        $adminEmail = 'admin.web.' . uniqid() . '@gmail.com';
        Akun::create([
            'notelp' => '0811' . random_int(10000000, 99999999),
            'nama' => 'Admin PPA Web',
            'email' => $adminEmail,
            'password' => Hash::make('Rahasia123!'),
            'role' => 'admin_ppa',
            'is_active' => true,
        ]);

        $mockVerifier = Mockery::mock(GoogleTokenVerifier::class);
        $mockVerifier->shouldReceive('verify')
            ->once()
            ->with('tok-admin', null)
            ->andReturn([
                'google_id' => 'gid-admin-' . uniqid(),
                'email' => $adminEmail,
                'name' => 'Admin PPA Web',
                'avatar' => null,
                'email_verified' => true,
            ]);
        $mockVerifier->shouldReceive('verify')
            ->once()
            ->with('bad-tok', null)
            ->andThrow(new InvalidArgumentException('Token akses Google tidak valid.'));
        $this->app->instance(GoogleTokenVerifier::class, $mockVerifier);

        $this->postJson('/api/auth/google', ['access_token' => 'tok-admin'])
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->postJson('/api/auth/google', ['access_token' => 'bad-tok'])
            ->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_daftar_manual_mewajibkan_verifikasi_otp_email_lalu_bisa_login_via_email_atau_hp(): void
    {
        Mail::fake();

        $email = 'verif.baru.' . uniqid() . '@gmail.com';
        $notelp = '0815' . random_int(10000000, 99999999);
        RateLimiter::clear('mobile-reg-otp-verify:' . $email);
        RateLimiter::clear('mobile-login:' . $email . '|127.0.0.1');
        RateLimiter::clear('mobile-login:' . $notelp . '|127.0.0.1');

        // 1. Daftar manual dengan email mengirim OTP verifikasi 6 digit
        $this->postJson('/api/auth/register', [
            'notelp' => $notelp,
            'nama' => 'Pelapor Verifikasi',
            'email' => $email,
            'password' => 'SandiAman123',
            'gender' => 'Wanita',
            'alamat' => 'Nganjuk',
        ])->assertStatus(201)
            ->assertJsonPath('requires_email_verification', true)
            ->assertJsonPath('email', $email);

        $capturedOtp = null;
        Mail::assertSent(MobileEmailVerificationOtpMail::class, function (MobileEmailVerificationOtpMail $mail) use ($email, &$capturedOtp) {
            $capturedOtp = $mail->otp;
            return $mail->hasTo($email) && strlen($mail->otp) === 6;
        });
        $this->assertNotNull($capturedOtp);

        // 2. Sebelum verifikasi OTP, login ditolak dengan 403 EMAIL_NOT_VERIFIED
        $this->postJson('/api/auth/login', [
            'identifier' => $email,
            'password' => 'SandiAman123',
        ])->assertStatus(403)
            ->assertJsonPath('error_code', 'EMAIL_NOT_VERIFIED');

        // 3. Verifikasi OTP mengaktifkan akun & menerbitkan token Sanctum
        $verifyResp = $this->postJson('/api/auth/register/verify-email', [
            'email' => $email,
            'otp' => $capturedOtp,
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', $email);

        $this->assertNotEmpty($verifyResp->json('token'));

        // 4. Setelah terverifikasi, bisa login pakai EMAIL maupun NOMOR HP
        $this->postJson('/api/auth/login', [
            'identifier' => $email,
            'password' => 'SandiAman123',
        ])->assertOk()->assertJsonPath('user.email', $email);

        $this->postJson('/api/auth/login', [
            'identifier' => $notelp,
            'password' => 'SandiAman123',
        ])->assertOk()->assertJsonPath('user.notelp', $notelp);
    }

    public function test_brute_force_login_terkunci_setelah_lima_kali_gagal_dan_logout_mencabut_token(): void
    {
        $email = 'lockout.' . uniqid() . '@gmail.com';
        $notelp = '0816' . random_int(10000000, 99999999);
        RateLimiter::clear('mobile-login:' . $email . '|127.0.0.1');

        $user = UserMobile::create([
            'notelp' => $notelp,
            'nama' => 'Pelapor Lockout',
            'email' => $email,
            'password' => Hash::make('SandiBenar123'),
            'role' => 'user',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        // 5 kali salah -> 401
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', [
                'identifier' => $email,
                'password' => 'SalahTerus123',
            ])->assertStatus(401);
        }

        // Percobaan ke-6 -> terkunci 429
        $this->postJson('/api/auth/login', [
            'identifier' => $email,
            'password' => 'SandiBenar123',
        ])->assertStatus(429)
            ->assertJsonPath('error_code', 'LOGIN_LOCKED');

        // Bersihkan lockout, login sukses, lalu tes server-side logout mencabut token
        RateLimiter::clear('mobile-login:' . $email . '|127.0.0.1');
        $loginResp = $this->postJson('/api/auth/login', [
            'identifier' => $email,
            'password' => 'SandiBenar123',
        ])->assertOk();

        $token = $loginResp->json('token');
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->withToken($token)
            ->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id_akun,
        ]);
    }

    public function test_tautkan_google_dari_profil_dan_ubah_kata_sandi_dengan_verifikasi_sandi_lama(): void
    {
        $user = UserMobile::create([
            'notelp' => '0817' . random_int(10000000, 99999999),
            'nama' => 'Pelapor Profil',
            'email' => 'profil.' . uniqid() . '@gmail.com',
            'password' => Hash::make('SandiLama123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $newGoogleEmail = 'tautan.' . uniqid() . '@gmail.com';
        $newGoogleId = 'gid-profil-' . uniqid();

        $mock = Mockery::mock(GoogleTokenVerifier::class);
        $mock->shouldReceive('verify')->once()->andReturn([
            'google_id' => $newGoogleId,
            'email' => $newGoogleEmail,
            'name' => 'Pelapor Profil',
            'avatar' => 'https://example.com/pic.png',
            'email_verified' => true,
        ]);
        $this->app->instance(GoogleTokenVerifier::class, $mock);

        Sanctum::actingAs($user, ['mobile']);

        $this->postJson('/api/auth/google/link', ['access_token' => 'tok-link'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.google_id', $newGoogleId);

        // Ubah kata sandi gagal bila current_password salah
        $this->postJson('/api/auth/ubahpassword', [
            'current_password' => 'Salah1234',
            'password' => 'SandiBaru123',
            'password2' => 'SandiBaru123',
        ])->assertStatus(422);

        // Ubah kata sandi berhasil bila current_password benar
        $this->postJson('/api/auth/ubahpassword', [
            'current_password' => 'SandiLama123',
            'password' => 'SandiBaru123',
            'password2' => 'SandiBaru123',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('SandiBaru123', $user->fresh()->password));
    }

    public function test_siklus_penuh_lupa_sandi_via_otp_gmail_mencabut_token_lama(): void
    {
        Mail::fake();

        $email = 'otp.user.' . uniqid() . '@gmail.com';
        $notelp = '0813' . random_int(10000000, 99999999);
        RateLimiter::clear('mobile-otp-send:' . $email . '|127.0.0.1');
        RateLimiter::clear('mobile-otp-verify:' . $email);
        RateLimiter::clear('mobile-login:' . $notelp . '|127.0.0.1');

        $user = UserMobile::create([
            'notelp' => $notelp,
            'nama' => 'Pelapor OTP Uji',
            'email' => $email,
            'password' => Hash::make('SandiLama123!'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $user->createToken('mobile', ['mobile'])->plainTextToken;

        // 1. Kirim OTP ke Gmail
        $this->postJson('/api/auth/forgot-password/email', ['email' => $email])
            ->assertOk()
            ->assertJsonPath('success', true);

        $capturedOtp = null;
        Mail::assertSent(MobileOtpResetPasswordMail::class, function (MobileOtpResetPasswordMail $mail) use ($email, &$capturedOtp) {
            $capturedOtp = $mail->otp;
            return $mail->hasTo($email) && strlen($mail->otp) === 6;
        });
        $this->assertNotNull($capturedOtp);

        // OTP di DB tersimpan dalam bentuk hash (bukan plaintext)
        $this->assertNotSame($capturedOtp, $user->fresh()->otp);
        $this->assertTrue(Hash::check($capturedOtp, $user->fresh()->otp));

        // 2. OTP salah ditolak (422)
        $this->postJson('/api/auth/forgot-password/verify-otp', [
            'email' => $email,
            'otp' => $capturedOtp === '000000' ? '111111' : '000000',
        ])->assertStatus(422);

        // 3. OTP benar mengembalikan reset_token sekali pakai
        $verifyResp = $this->postJson('/api/auth/forgot-password/verify-otp', [
            'email' => $email,
            'otp' => $capturedOtp,
        ])->assertOk()
            ->assertJsonPath('success', true);

        $resetToken = $verifyResp->json('reset_token');
        $this->assertNotEmpty($resetToken);

        // 4. Reset kata sandi menggunakan reset_token
        $this->postJson('/api/auth/forgot-password/reset', [
            'email' => $email,
            'reset_token' => $resetToken,
            'password' => 'SandiBaru999!',
            'password_confirmation' => 'SandiBaru999!',
        ])->assertOk()
            ->assertJsonPath('success', true);

        // Token reset tidak bisa dipakai ulang
        $this->postJson('/api/auth/forgot-password/reset', [
            'email' => $email,
            'reset_token' => $resetToken,
            'password' => 'SandiLain999!',
            'password_confirmation' => 'SandiLain999!',
        ])->assertStatus(422);

        // Token Sanctum lama sudah dicabut
        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $user->id_akun,
        ]);

        // Login memakai sandi baru berhasil
        $this->postJson('/api/auth/login', [
            'notelp' => $notelp,
            'password' => 'SandiBaru999!',
        ])->assertOk();
    }

    public function test_otp_gmail_menolak_admin_web_dan_email_tidak_terdaftar(): void
    {
        Mail::fake();

        $adminEmail = 'admin.otp.' . uniqid() . '@gmail.com';
        Akun::create([
            'notelp' => '0811' . random_int(10000000, 99999999),
            'nama' => 'Admin Dinsos',
            'email' => $adminEmail,
            'password' => Hash::make('Rahasia123!'),
            'role' => 'admin_dinsos',
            'is_active' => true,
        ]);

        $this->postJson('/api/auth/forgot-password/email', ['email' => $adminEmail])
            ->assertStatus(403);

        $this->postJson('/api/auth/forgot-password/email', ['email' => 'tidak.ada.' . uniqid() . '@gmail.com'])
            ->assertStatus(404);

        Mail::assertNothingSent();
    }
}
