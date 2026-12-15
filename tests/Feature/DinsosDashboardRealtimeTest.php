<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\Laporan;
use App\Models\UserMobile;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DinsosDashboardRealtimeTest extends TestCase
{
    use DatabaseTransactions;

    private function buatAdmin(string $role): Akun
    {
        return Akun::create([
            'notelp' => '0811' . random_int(10000000, 99999999),
            'nama' => 'Admin ' . $role,
            'email' => $role . '.dinsosdash.' . uniqid() . '@contoh.test',
            'password' => Hash::make('rahasia123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function buatLaporan(UserMobile $pelapor, array $attrs): Laporan
    {
        $penanda = 'UJI-DINSOS-DASH-' . uniqid();
        Laporan::create(array_merge([
            'id_laporan' => 'TEMP-' . random_int(100000, 999999),
            'id_akun' => $pelapor->id_akun,
            'judul' => $penanda,
            'kategori' => 'unset',
            'status' => 'dikirim',
        ], $attrs));

        return Laporan::where('judul', $penanda)->firstOrFail();
    }

    public function test_dashboard_stats_dinsos_realtime_efisien_dan_terisolasi_dari_ppa(): void
    {
        $adminDinsos = $this->buatAdmin('admin_dinsos');
        $adminPpa = $this->buatAdmin('admin_ppa');
        $pelapor = UserMobile::create([
            'notelp' => '0812' . random_int(10000000, 99999999),
            'nama' => 'Pelapor Dinsos Uji',
            'email' => 'pelapor.dinsosdash.' . uniqid() . '@contoh.test',
            'password' => Hash::make('rahasia123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $tahun = (int) Carbon::now()->year;
        $bulanIndex = ((int) Carbon::now()->month) - 1;

        // 1. Admin PPA tidak boleh mengakses stats dashboard Dinsos
        $this->actingAs($adminPpa)
            ->getJson(route('dinsos.dashboard.stats', ['tahun' => $tahun]))
            ->assertForbidden();

        // 2. Baseline stats Dinsos dengan query ringan (<= 10 query) + no-store header
        $this->actingAs($adminDinsos);
        DB::enableQueryLog();
        $baselineResp = $this->getJson(route('dinsos.dashboard.stats', ['tahun' => $tahun]))
            ->assertOk()
            ->assertJsonStructure([
                'tahun_aktif',
                'bulan',
                'series',
                'kpi' => ['total_laporan', 'menunggu_verifikasi', 'sedang_diproses', 'selesai', 'ditolak'],
                'layanan_list',
                'status_ringkas',
                'laporan_terbaru',
                'fingerprint',
                'synced_at',
            ]);
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(10, $queryCount, "Dinsos dashboard stats seharusnya efisien, aktual: {$queryCount}.");
        $this->assertStringContainsString('no-store', (string) $baselineResp->headers->get('Cache-Control'));

        // Pastikan 3 layanan resmi PJSRK
        $seriesKeys = collect($baselineResp->json('series'))->pluck('key')->all();
        $this->assertSame(array_keys(Laporan::LAYANAN_PJSRK), $seriesKeys);

        $baseKpi = $baselineResp->json('kpi');
        $baseRehabBulanIni = (int) $baselineResp->json("series.0.data.{$bulanIndex}");
        $baseFingerprint = (string) $baselineResp->json('fingerprint');

        // 3. Laporan PPA TIDAK boleh mengubah angka dashboard Dinsos
        $this->buatLaporan($pelapor, [
            'kategori' => 'Kekerasan Fisik',
            'layanan_pjsrk' => null,
            'status' => 'selesai',
        ]);

        $afterPpa = $this->getJson(route('dinsos.dashboard.stats', ['tahun' => $tahun]))->assertOk();
        $this->assertSame($baseKpi, $afterPpa->json('kpi'));
        $this->assertSame($baseRehabBulanIni, (int) $afterPpa->json("series.0.data.{$bulanIndex}"));

        // 4. Laporan PJSRK baru langsung memperbarui KPI, titik bulan, dan fingerprint
        $this->buatLaporan($pelapor, [
            'kategori' => 'unset',
            'layanan_pjsrk' => 'rehabilitasi_sosial',
            'status' => 'dikirim',
        ]);
        $this->buatLaporan($pelapor, [
            'kategori' => 'unset',
            'layanan_pjsrk' => 'rehabilitasi_sosial',
            'status' => 'selesai',
        ]);

        $afterDinsos = $this->getJson(route('dinsos.dashboard.stats', ['tahun' => $tahun]))->assertOk();
        $this->assertSame($baseKpi['total_laporan'] + 2, (int) $afterDinsos->json('kpi.total_laporan'));
        $this->assertSame($baseKpi['menunggu_verifikasi'] + 1, (int) $afterDinsos->json('kpi.menunggu_verifikasi'));
        $this->assertSame($baseKpi['selesai'] + 1, (int) $afterDinsos->json('kpi.selesai'));
        $this->assertSame($baseRehabBulanIni + 2, (int) $afterDinsos->json("series.0.data.{$bulanIndex}"));
        $this->assertNotSame($baseFingerprint, (string) $afterDinsos->json('fingerprint'));

        // 5. Halaman HTML /dinsos/dashboard memuat grafik, ringkasan analitik, & endpoint polling
        $this->get(route('dinsos.dashboard'))
            ->assertOk()
            ->assertSee('data-stats-url="' . route('dinsos.dashboard.stats') . '"', false)
            ->assertSee('id="dinsosBarChart"', false)
            ->assertSee('height: 360px', false);
    }
}
