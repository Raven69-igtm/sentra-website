<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Akun;
use App\Models\SystemSetting;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Tests\TestCase;

class SuperadminSecurityManagementTest extends TestCase
{
    use DatabaseTransactions;

    protected function tearDown(): void
    {
        SystemSetting::flushCache();
        parent::tearDown();
    }

    private function makeUser(string $role): Akun
    {
        return Akun::create([
            'nama' => 'Uji ' . $role . ' ' . Str::random(4),
            'email' => $role . '.' . Str::random(8) . '@sentra.test',
            'notelp' => '0812' . random_int(10000000, 99999999),
            'password' => 'RahasiaUji123!',
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_halaman_keamanan_hanya_dapat_diakses_superadmin_dan_mendukung_tiga_tab(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $adminPpa = $this->makeUser('admin_ppa');
        $adminDinsos = $this->makeUser('admin_dinsos');

        $this->actingAs($adminPpa)->get(route('superadmin.security.index'))->assertForbidden();
        $this->actingAs($adminDinsos)->get(route('superadmin.security.index'))->assertForbidden();

        $this->actingAs($superadmin)
            ->get(route('superadmin.security.index', ['tab' => 'sessions']))
            ->assertOk()
            ->assertSee('Keamanan & Akses Sistem')
            ->assertSee('Daftar Sesi Login Web Aktif');

        $this->actingAs($superadmin)
            ->get(route('superadmin.security.index', ['tab' => 'tokens']))
            ->assertOk()
            ->assertSee('Daftar Token API Aplikasi Mobile');

        $this->actingAs($superadmin)
            ->get(route('superadmin.security.index', ['tab' => 'failed']))
            ->assertOk()
            ->assertSee('Riwayat Percobaan Login Gagal');
    }

    public function test_superadmin_dapat_memutus_sesi_lain_namun_sesi_sendiri_terlindungi(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $otherUser = $this->makeUser('admin_ppa');
        $nowTs = Carbon::now()->getTimestamp();

        $otherSessionId = 'other_ses_' . Str::random(16);
        $secondOtherSessionId = 'other_ses2_' . Str::random(16);

        DB::table('sessions')->insert([
            [
                'id' => $otherSessionId,
                'user_id' => $otherUser->id_akun,
                'ip_address' => '198.51.100.12',
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/126.0',
                'payload' => base64_encode('a:0:{}'),
                'last_activity' => $nowTs,
            ],
            [
                'id' => $secondOtherSessionId,
                'user_id' => $otherUser->id_akun,
                'ip_address' => '198.51.100.13',
                'user_agent' => 'Mozilla/5.0 (Linux; Android 14) Chrome/126.0',
                'payload' => base64_encode('a:0:{}'),
                'last_activity' => $nowTs,
            ],
        ]);

        // Putus satu sesi lain
        $this->actingAs($superadmin)
            ->delete(route('superadmin.security.sessions.revoke', ['sessionId' => $otherSessionId]))
            ->assertRedirect(route('superadmin.security.index', ['tab' => 'sessions']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('sessions', ['id' => $otherSessionId]);
        $this->assertDatabaseHas('sessions', ['id' => $secondOtherSessionId]);
        $this->assertDatabaseHas('activity_logs', [
            'akun_id' => $superadmin->id_akun,
            'module' => 'keamanan',
            'status' => 'berhasil',
        ]);

        // Putus semua sesi lain secara massal
        $this->actingAs($superadmin)
            ->post(route('superadmin.security.sessions.revoke-others'))
            ->assertRedirect(route('superadmin.security.index', ['tab' => 'sessions']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('sessions', ['id' => $secondOtherSessionId]);
    }

    public function test_superadmin_dapat_mencabut_dan_membersihkan_token_api_tanpa_membocorkan_hash(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $mobileUser = $this->makeUser('user');
        $secretHash = hash('sha256', 'rahasia-super-unik-' . Str::random(24));

        $activeTokenId = DB::table('personal_access_tokens')->insertGetId([
            'tokenable_type' => Akun::class,
            'tokenable_id' => $mobileUser->id_akun,
            'name' => 'android-aktif-uji',
            'token' => $secretHash,
            'abilities' => '["mobile"]',
            'expires_at' => Carbon::now()->addDays(20),
            'created_at' => Carbon::now()->subDay(),
            'updated_at' => Carbon::now()->subDay(),
        ]);

        $expiredTokenId = DB::table('personal_access_tokens')->insertGetId([
            'tokenable_type' => Akun::class,
            'tokenable_id' => $mobileUser->id_akun,
            'name' => 'android-expired-uji',
            'token' => hash('sha256', Str::random(32)),
            'abilities' => '["mobile"]',
            'expires_at' => Carbon::now()->subDays(2),
            'created_at' => Carbon::now()->subDays(10),
            'updated_at' => Carbon::now()->subDays(10),
        ]);

        // Pastikan hash token mentah tidak pernah tampil di HTML
        $this->actingAs($superadmin)
            ->get(route('superadmin.security.index', ['tab' => 'tokens']))
            ->assertOk()
            ->assertSee('android-aktif-uji')
            ->assertDontSee($secretHash, false);

        // Bersihkan token kedaluwarsa (token aktif tidak boleh terhapus)
        $this->actingAs($superadmin)
            ->post(route('superadmin.security.tokens.prune-expired'))
            ->assertRedirect(route('superadmin.security.index', ['tab' => 'tokens']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $expiredTokenId]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $activeTokenId]);

        // Cabut token spesifik
        $this->actingAs($superadmin)
            ->delete(route('superadmin.security.tokens.revoke', ['tokenId' => $activeTokenId]))
            ->assertRedirect(route('superadmin.security.index', ['tab' => 'tokens']))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $activeTokenId]);
    }

    public function test_dashboard_superadmin_memiliki_tautan_drilldown_keamanan(): void
    {
        $superadmin = $this->makeUser('superadmin');

        $this->actingAs($superadmin)
            ->get(route('superadmin.dashboard'))
            ->assertOk()
            ->assertSee('Kelola Keamanan')
            ->assertSee(route('superadmin.security.index'), false)
            ->assertSee(route('superadmin.security.index', ['tab' => 'sessions']), false)
            ->assertSee(route('superadmin.security.index', ['tab' => 'tokens', 'filter' => 'expiring']))
            ->assertSee(route('superadmin.audit.index', ['tab' => 'login', 'status' => 'gagal']))
            ->assertSee(route('superadmin.audit.index', ['tab' => 'login']), false);
    }

    public function test_superadmin_dapat_memblokir_dan_membuka_blokir_ip_serta_menolak_login_dari_ip_terblokir(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $staff = $this->makeUser('admin_ppa');
        $blockedIp = '203.0.113.55';

        // Anti self-lockout: menolak pemblokiran IP sendiri (127.0.0.1)
        $this->actingAs($superadmin)
            ->post(route('superadmin.security.ip.block'), [
                'ip' => '127.0.0.1',
                'hours' => 24,
            ])
            ->assertRedirect(route('superadmin.security.index', ['tab' => 'failed']))
            ->assertSessionHas('error');

        // Blokir IP eksternal yang mencurigakan
        $this->actingAs($superadmin)
            ->post(route('superadmin.security.ip.block'), [
                'ip' => $blockedIp,
                'hours' => 24,
                'reason' => 'Uji blokir brute force',
            ])
            ->assertRedirect(route('superadmin.security.index', ['tab' => 'failed']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('activity_logs', [
            'akun_id' => $superadmin->id_akun,
            'module' => 'keamanan',
            'reference' => 'IPBLOCK-' . $blockedIp,
            'status' => 'berhasil',
        ]);

        // Pastikan daftar IP terblokir muncul di tab Failed Logins
        $this->actingAs($superadmin)
            ->get(route('superadmin.security.index', ['tab' => 'failed']))
            ->assertOk()
            ->assertSee($blockedIp)
            ->assertSee('Alamat IP Diblokir Sementara');

        // Logout lalu coba login dengan kredensial valid dari IP terblokir -> harus ditolak
        Auth::logout();

        $this->withServerVariables(['REMOTE_ADDR' => $blockedIp])
            ->post('/login', [
                'email' => $staff->email,
                'password' => 'RahasiaUji123!',
            ])
            ->assertSessionHasErrors('login');

        $this->assertGuest();

        // Superadmin membuka blokir IP
        $this->actingAs($superadmin)
            ->delete(route('superadmin.security.ip.unblock', ['ip' => $blockedIp]))
            ->assertRedirect(route('superadmin.security.index', ['tab' => 'failed']))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('activity_logs', [
            'akun_id' => $superadmin->id_akun,
            'module' => 'keamanan',
            'reference' => 'IPUNBLOCK-' . $blockedIp,
            'status' => 'berhasil',
        ]);

        // Setelah dibuka blokirnya, staf dapat login kembali dari IP tersebut
        Auth::logout();

        $this->withServerVariables(['REMOTE_ADDR' => $blockedIp])
            ->post('/login', [
                'email' => $staff->email,
                'password' => 'RahasiaUji123!',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($staff);
    }

    public function test_superadmin_dapat_mereset_rate_limit_login_gagal(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $email = 'staf.terkunci.' . Str::random(6) . '@sentra.test';
        $ip = '198.51.100.77';
        $throttleKey = Str::transliterate(Str::lower($email) . '|' . $ip);

        RateLimiter::clear($throttleKey);
        for ($i = 0; $i < 5; $i++) {
            RateLimiter::hit($throttleKey, 60);
        }

        $this->assertTrue(RateLimiter::tooManyAttempts($throttleKey, 5));

        // Buat log percobaan login gagal untuk email & IP tersebut agar tampil di tab Failed Logins
        ActivityLog::create([
            'nama' => 'Tidak Dikenal',
            'role' => 'guest',
            'instansi' => 'Sistem',
            'activity_type' => 'login',
            'module' => 'auth',
            'description' => "Percobaan login gagal: email atau password salah (email: {$email}).",
            'status' => 'gagal',
            'ip_address' => $ip,
            'user_agent' => 'TestBrowser',
        ]);

        // Saat rate-limit aktif: tombol Buka Kunci & Blokir IP harus tampil
        $this->actingAs($superadmin)
            ->get(route('superadmin.security.index', ['tab' => 'failed']))
            ->assertOk()
            ->assertSee($email)
            ->assertSee('Buka Kunci')
            ->assertSee('Blokir IP');

        $this->actingAs($superadmin)
            ->post(route('superadmin.security.ratelimit.clear'), [
                'email' => $email,
                'ip' => $ip,
            ])
            ->assertRedirect(route('superadmin.security.index', ['tab' => 'failed']))
            ->assertSessionHas('success');

        $this->assertSame(0, RateLimiter::attempts($throttleKey));
        $this->assertDatabaseHas('activity_logs', [
            'akun_id' => $superadmin->id_akun,
            'module' => 'keamanan',
            'reference' => 'UNLOCK-' . substr(sha1($throttleKey), 0, 8),
            'status' => 'berhasil',
        ]);

        // Setelah rate-limit direset: tombol Buka Kunci langsung hilang dari halaman
        $this->actingAs($superadmin)
            ->get(route('superadmin.security.index', ['tab' => 'failed']))
            ->assertOk()
            ->assertSee($email)
            ->assertDontSee('unlock-rl-');
    }

    public function test_tab_api_token_menampilkan_penjelasan_dan_mendukung_pencarian(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $mobileUser = $this->makeUser('user');
        $uniqueAlpha = 'android-cari-alpha-' . Str::random(5);
        $uniqueBeta = 'android-cari-beta-' . Str::random(5);

        DB::table('personal_access_tokens')->insert([
            [
                'tokenable_type' => Akun::class,
                'tokenable_id' => $mobileUser->id_akun,
                'name' => $uniqueAlpha,
                'token' => hash('sha256', Str::random(32)),
                'abilities' => '["mobile"]',
                'expires_at' => Carbon::now()->addDays(15),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
            [
                'tokenable_type' => Akun::class,
                'tokenable_id' => $mobileUser->id_akun,
                'name' => $uniqueBeta,
                'token' => hash('sha256', Str::random(32)),
                'abilities' => '["mobile"]',
                'expires_at' => Carbon::now()->addDays(15),
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ],
        ]);

        $this->actingAs($superadmin)
            ->get(route('superadmin.security.index', ['tab' => 'tokens', 'q' => $uniqueAlpha]))
            ->assertOk()
            ->assertSee('Apa itu API Token?')
            ->assertSee($uniqueAlpha)
            ->assertDontSee($uniqueBeta);
    }
}
