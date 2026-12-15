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

class PpaDashboardRealtimeTest extends TestCase
{
    use DatabaseTransactions;

    private function buatAdmin(string $role): Akun
    {
        return Akun::create([
            'notelp' => '0811' . random_int(10000000, 99999999),
            'nama' => 'Admin ' . $role,
            'email' => $role . '.dash.' . uniqid() . '@contoh.test',
            'password' => Hash::make('rahasia123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function buatLaporan(UserMobile $pelapor, array $attrs): Laporan
    {
        $penanda = 'UJI-DASH-' . uniqid();
        Laporan::create(array_merge([
            'id_laporan' => 'TEMP-' . random_int(100000, 999999),
            'id_akun' => $pelapor->id_akun,
            'judul' => $penanda,
            'kategori' => 'Kekerasan Fisik',
            'status' => 'dikirim',
        ], $attrs));

        return Laporan::where('judul', $penanda)->firstOrFail();
    }

    public function test_dashboard_stats_realtime_terupdate_efisien_dan_terisolasi_dari_dinsos(): void
    {
        $adminPpa = $this->buatAdmin('admin_ppa');
        $adminDinsos = $this->buatAdmin('admin_dinsos');
        $pelapor = UserMobile::create([
            'notelp' => '0812' . random_int(10000000, 99999999),
            'nama' => 'Pelapor Dashboard Uji',
            'email' => 'pelapor.dash.' . uniqid() . '@contoh.test',
            'password' => Hash::make('rahasia123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $tahun = (int) Carbon::now()->year;
        $bulanIndex = ((int) Carbon::now()->month) - 1;

        // 1. Admin Dinsos ditolak 403 pada endpoint stats PPA
        $this->actingAs($adminDinsos)
            ->getJson(route('dashboard.stats', ['tahun' => $tahun]))
            ->assertForbidden();

        // 2. Baseline stats PPA + verifikasi query sangat ringan (<= 10 query, bukan 81)
        $this->actingAs($adminPpa);
        DB::enableQueryLog();
        $baselineResp = $this->getJson(route('dashboard.stats', ['tahun' => $tahun]))
            ->assertOk()
            ->assertJsonStructure([
                'tahun_aktif',
                'bulan',
                'series',
                'kpi' => ['total_masuk', 'total_diproses', 'total_selesai', 'total_dirujuk'],
                'kategori_list',
                'laporan_terbaru',
                'fingerprint',
                'synced_at',
            ]);
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(10, $queryCount, "Dashboard stats seharusnya memakai query agregasi ringan, aktual: {$queryCount}.");
        $this->assertStringContainsString('no-store', (string) $baselineResp->headers->get('Cache-Control'));

        // Pastikan hanya 5 kategori resmi PPA (Penelantaran milik Dinsos tidak ikut)
        $seriesLabels = collect($baselineResp->json('series'))->pluck('label')->all();
        $this->assertSame(Laporan::PPA_CATEGORIES, $seriesLabels);
        $this->assertNotContains('Penelantaran', $seriesLabels);

        $baseKpi = $baselineResp->json('kpi');
        $baseFisikBulanIni = (int) $baselineResp->json("series.0.data.{$bulanIndex}");
        $baseFingerprint = (string) $baselineResp->json('fingerprint');

        // 3. Buat laporan Dinsos (Penelantaran & PJSRK) -> TIDAK boleh mengubah angka PPA
        $this->buatLaporan($pelapor, [
            'kategori' => 'Penelantaran',
            'status' => 'selesai',
        ]);
        $this->buatLaporan($pelapor, [
            'kategori' => 'unset',
            'layanan_pjsrk' => 'rehabilitasi_sosial',
            'status' => 'selesai',
        ]);

        $afterDinsos = $this->getJson(route('dashboard.stats', ['tahun' => $tahun]))->assertOk();
        $this->assertSame($baseKpi, $afterDinsos->json('kpi'));
        $this->assertSame($baseFisikBulanIni, (int) $afterDinsos->json("series.0.data.{$bulanIndex}"));

        // 4. Buat laporan PPA baru: 1 mobile 'unset' (dikirim), 1 'Kekerasan Fisik' (dirujuk), 1 'Kekerasan Fisik' (selesai)
        $this->buatLaporan($pelapor, [
            'kategori' => 'unset',
            'layanan_pjsrk' => null,
            'status' => 'dikirim',
        ]);
        $this->buatLaporan($pelapor, [
            'kategori' => 'Kekerasan Fisik',
            'status' => 'dirujuk',
        ]);
        $this->buatLaporan($pelapor, [
            'kategori' => 'Kekerasan Fisik',
            'status' => 'selesai',
        ]);

        $afterPpa = $this->getJson(route('dashboard.stats', ['tahun' => $tahun]))->assertOk();

        // total_masuk +3 (termasuk mobile unset), selesai +1 (tidak dobel dengan dirujuk), dirujuk +1
        $this->assertSame($baseKpi['total_masuk'] + 3, (int) $afterPpa->json('kpi.total_masuk'));
        $this->assertSame($baseKpi['total_selesai'] + 1, (int) $afterPpa->json('kpi.total_selesai'));
        $this->assertSame($baseKpi['total_dirujuk'] + 1, (int) $afterPpa->json('kpi.total_dirujuk'));

        // Grafik "Tren Laporan Selesai" (selesai & dirujuk) bulan ini untuk Kekerasan Fisik bertambah +2
        $this->assertSame($baseFisikBulanIni + 2, (int) $afterPpa->json("series.0.data.{$bulanIndex}"));
        $this->assertNotSame($baseFingerprint, (string) $afterPpa->json('fingerprint'));

        // 5. Halaman HTML /dashboard memuat polling endpoint tanpa badge Live
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('data-stats-url="' . route('dashboard.stats') . '"', false)
            ->assertDontSee('ppa-live-badge', false)
            ->assertSee('height: 360px', false);
    }
}
