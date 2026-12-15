<?php

namespace Tests\Feature;

use App\Console\Commands\BackupDatabase;
use App\Models\ActivityLog;
use App\Models\Akun;
use App\Models\SystemDailyUptime;
use App\Models\SystemSetting;
use App\Services\SystemUptimeService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SuperadminSystemHealthAndBackupTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array<int, string> */
    private array $createdBackupPaths = [];

    protected function tearDown(): void
    {
        foreach ($this->createdBackupPaths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->createdBackupPaths = [];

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

    public function test_perintah_artisan_backup_membuat_file_sql_dan_memperbarui_last_backup(): void
    {
        $exitCode = Artisan::call('sentra:backup-db', ['--retention' => 0]);

        $this->assertSame(0, $exitCode);
        $this->assertNotNull(BackupDatabase::$lastCreatedFile);

        $filePath = storage_path('backups' . DIRECTORY_SEPARATOR . BackupDatabase::$lastCreatedFile);
        $this->createdBackupPaths[] = $filePath;

        $this->assertFileExists($filePath);
        $this->assertGreaterThan(100, filesize($filePath));

        $content = file_get_contents($filePath);
        $this->assertStringContainsString('CREATE TABLE', (string) $content);

        $savedAt = SystemSetting::get('last_backup_at');
        $this->assertNotEmpty($savedAt);
        $this->assertTrue(Carbon::parse($savedAt)->isToday());
    }

    public function test_superadmin_dapat_menjalankan_dan_mengunduh_backup_serta_role_lain_ditolak(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $adminPpa = $this->makeUser('admin_ppa');
        $adminDinsos = $this->makeUser('admin_dinsos');

        // Admin PPA & Dinsos wajib ditolak 403
        $this->actingAs($adminPpa)
            ->post(route('superadmin.system.backup'))
            ->assertForbidden();

        $this->actingAs($adminDinsos)
            ->post(route('superadmin.system.backup'))
            ->assertForbidden();

        // Superadmin menjalankan backup
        $runResponse = $this->actingAs($superadmin)
            ->post(route('superadmin.system.backup'));

        $runResponse->assertRedirect(route('superadmin.dashboard'))
            ->assertSessionHas('success');

        $filename = BackupDatabase::$lastCreatedFile;
        $this->assertNotNull($filename);
        $this->createdBackupPaths[] = storage_path('backups' . DIRECTORY_SEPARATOR . $filename);

        $this->assertDatabaseHas('activity_logs', [
            'akun_id' => $superadmin->id_akun,
            'module' => 'sistem',
            'reference' => $filename,
            'status' => 'berhasil',
        ]);

        // Dashboard menampilkan file di modal unduh
        $this->actingAs($superadmin)
            ->get(route('superadmin.dashboard'))
            ->assertOk()
            ->assertSee('Backup Sekarang')
            ->assertSee($filename, false);

        // Admin PPA tidak boleh mengunduh
        $this->actingAs($adminPpa)
            ->get(route('superadmin.system.backup.download', ['filename' => $filename]))
            ->assertForbidden();

        // Nama file non-SQL / path traversal harus 404
        $this->actingAs($superadmin)
            ->get(route('superadmin.system.backup.download', ['filename' => 'not-allowed.txt']))
            ->assertNotFound();

        // Superadmin dapat mengunduh berkas SQL
        $download = $this->actingAs($superadmin)
            ->get(route('superadmin.system.backup.download', ['filename' => $filename]));

        $download->assertOk();
        $this->assertStringContainsString(
            $filename,
            (string) $download->headers->get('content-disposition')
        );
    }

    public function test_active_sessions_hanya_menghitung_pengguna_login_dan_expiring_tokens_mendukung_sanctum_expiration(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $nowTs = Carbon::now()->getTimestamp();

        $beforeResponse = $this->actingAs($superadmin)->get(route('superadmin.dashboard'));
        $beforeSecurity = $beforeResponse->viewData('securityActivityOverview');
        $baseSessions = (int) $beforeSecurity['active_sessions'];
        $baseExpiring = (int) $beforeSecurity['expiring_tokens'];

        // Masukkan 1 sesi guest anonim (user_id NULL) dan 1 sesi user terautentikasi
        DB::table('sessions')->insert([
            [
                'id' => 'anon_' . Str::random(24),
                'user_id' => null,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'GuestBrowser',
                'payload' => base64_encode('a:0:{}'),
                'last_activity' => $nowTs,
            ],
            [
                'id' => 'auth_' . Str::random(24),
                'user_id' => $superadmin->id_akun,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'AuthBrowser',
                'payload' => base64_encode('a:0:{}'),
                'last_activity' => $nowTs,
            ],
        ]);

        // Masukkan 2 token yang akan kedaluwarsa dalam 7 hari:
        // 1) eksplisit expires_at = +2 hari
        // 2) implisit via config('sanctum.expiration') (expires_at = NULL, created_at = expiration - 3 hari)
        config(['sanctum.expiration' => 43200]); // 30 hari
        DB::table('personal_access_tokens')->insert([
            [
                'tokenable_type' => Akun::class,
                'tokenable_id' => $superadmin->id_akun,
                'name' => 'explicit-expiring',
                'token' => hash('sha256', Str::random(40)),
                'abilities' => '["mobile"]',
                'expires_at' => Carbon::now()->addDays(2),
                'created_at' => Carbon::now()->subDays(5),
                'updated_at' => Carbon::now()->subDays(5),
            ],
            [
                'tokenable_type' => Akun::class,
                'tokenable_id' => $superadmin->id_akun,
                'name' => 'implicit-sanctum-expiring',
                'token' => hash('sha256', Str::random(40)),
                'abilities' => '["mobile"]',
                'expires_at' => null,
                'created_at' => Carbon::now()->subMinutes(43200)->addDays(3),
                'updated_at' => Carbon::now()->subMinutes(43200)->addDays(3),
            ],
            [
                'tokenable_type' => Akun::class,
                'tokenable_id' => $superadmin->id_akun,
                'name' => 'fresh-token-not-expiring-soon',
                'token' => hash('sha256', Str::random(40)),
                'abilities' => '["mobile"]',
                'expires_at' => null,
                'created_at' => Carbon::now()->subDay(),
                'updated_at' => Carbon::now()->subDay(),
            ],
        ]);

        $afterResponse = $this->actingAs($superadmin)->get(route('superadmin.dashboard'));
        $afterSecurity = $afterResponse->viewData('securityActivityOverview');

        // Hanya sesi terautentikasi yang bertambah (+1, bukan +2)
        $this->assertSame($baseSessions + 1, (int) $afterSecurity['active_sessions']);

        // Kedua token (eksplisit + implisit Sanctum) terdeteksi (+2), token baru tidak ikut
        $this->assertSame($baseExpiring + 2, (int) $afterSecurity['expiring_tokens']);
    }

    public function test_uptime_harian_memecah_lintas_tengah_malam_dan_mengakumulasi_restart_tanpa_ganda(): void
    {
        SystemDailyUptime::query()->delete();
        $service = app(SystemUptimeService::class);

        // 1) Server menyala 10 jam melintasi tengah malam: 20:00 (2026-12-03) -> 06:00 (2026-12-04)
        $service->sync(Carbon::parse('2026-12-04 06:00:00'), 10 * 3600);

        $this->assertSame(
            4 * 3600,
            (int) SystemDailyUptime::whereDate('uptime_date', '2026-12-03')->value('uptime_seconds')
        );
        $this->assertSame(
            6 * 3600,
            (int) SystemDailyUptime::whereDate('uptime_date', '2026-12-04')->value('uptime_seconds')
        );

        // 2) Sync ulang 30 menit kemudian pada boot yang sama -> hanya tambah 30 menit (tidak dobel)
        $service->sync(Carbon::parse('2026-12-04 06:30:00'), (10 * 3600) + 1800);

        $this->assertSame(
            (6 * 3600) + 1800,
            (int) SystemDailyUptime::whereDate('uptime_date', '2026-12-04')->value('uptime_seconds')
        );

        // 3) Server mati lalu restart pukul 08:00 dan menyala 1 jam 18 menit sampai 09:18 -> total hari ini = 7 jam 48 menit
        $service->sync(Carbon::parse('2026-12-04 09:18:00'), (1 * 3600) + (18 * 60));

        $series = $service->getDailySeries(7, Carbon::parse('2026-12-04'));

        $this->assertSame(7 * 60 + 48, $series['today']);
        $this->assertSame('7 jam 48 menit', $series['today_label']);
        $this->assertSame('7j 48m', $series['today_short']);
        $this->assertSame(7.8, $series['hours'][6]);
        $this->assertSame('4 jam', $series['formatted'][5]);
        $this->assertSame('7 jam 48 menit', $series['formatted'][6]);

        // 4) Perintah artisan sentra:record-uptime sukses dijalankan
        $this->assertSame(0, Artisan::call('sentra:record-uptime'));
    }
}
