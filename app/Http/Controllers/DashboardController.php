<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\Laporan;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        if (Auth::check() && Auth::user()->isAdminDinsos()) {
            return redirect()->route('dinsos.dashboard');
        }

        $tahunAktif = $this->resolveTahun($request);
        $data = $this->buildDashboardData($tahunAktif, Auth::user());

        return view('backend.layout.page_admin.dashboard', $data);
    }

    /**
     * Endpoint JSON ringan untuk pembaruan realtime (polling 5 detik)
     * grafik, KPI, sebaran kategori, dan 5 laporan terbaru Admin PPA.
     */
    public function stats(Request $request): JsonResponse
    {
        if (Auth::check() && Auth::user()->isAdminDinsos()) {
            abort(403, 'Admin Dinsos tidak memiliki akses ke statistik dashboard PPA.');
        }

        $tahunAktif = $this->resolveTahun($request);
        $data = $this->buildDashboardData($tahunAktif, Auth::user());

        return response()->json([
            'tahun_aktif' => $data['tahun_aktif'],
            'bulan' => $data['bulan'],
            'series' => $data['series'],
            'kpi' => [
                'total_masuk' => $data['total_masuk'],
                'total_diproses' => $data['total_diproses'],
                'total_selesai' => $data['total_selesai'],
                'total_dirujuk' => $data['total_dirujuk'],
            ],
            'kategori_list' => $data['kategori_list'],
            'laporan_terbaru' => $data['laporan_terbaru_payload'],
            'fingerprint' => $data['fingerprint'],
            'synced_at' => $data['synced_at'],
        ], 200, [
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    private function resolveTahun(Request $request): int
    {
        $tahunSekarang = (int) Carbon::now()->year;
        $requested = (int) $request->input('tahun', $tahunSekarang);

        if ($requested < 2000 || $requested > $tahunSekarang + 1) {
            return $tahunSekarang;
        }

        return $requested;
    }

    /**
     * Kumpulkan seluruh metrik Dashboard Admin PPA hanya dalam 3 query agregasi
     * ringan (menggantikan 81 query per-bulan sebelumnya) dan terisolasi penuh
     * pada scope Laporan::ppa().
     *
     * @return array<string, mixed>
     */
    private function buildDashboardData(int $tahunAktif, Akun $user): array
    {
        $tahunSekarang = (int) Carbon::now()->year;
        $tahunList = [];
        for ($i = 0; $i <= 5; $i++) {
            $tahunList[] = $tahunSekarang - $i;
        }
        if (! in_array($tahunAktif, $tahunList, true)) {
            $tahunList[] = $tahunAktif;
            rsort($tahunList);
        }

        $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $kategoriPpa = Laporan::PPA_CATEGORIES;

        // 1. Agregasi bulanan per 5 kategori resmi PPA (status selesai & dirujuk) — 1 query
        $monthlyRows = Laporan::ppa()
            ->selectRaw('MONTH(created_at) AS bulan, kategori, COUNT(*) AS total')
            ->whereIn('kategori', $kategoriPpa)
            ->whereIn('status', ['selesai', 'dirujuk'])
            ->whereYear('created_at', $tahunAktif)
            ->groupBy(DB::raw('MONTH(created_at)'), 'kategori')
            ->get();

        $monthlyMap = [];
        $kategoriTotals = [];
        foreach ($kategoriPpa as $kat) {
            $monthlyMap[$kat] = array_fill(0, 12, 0);
            $kategoriTotals[$kat] = 0;
        }

        foreach ($monthlyRows as $row) {
            $kat = (string) $row->kategori;
            $idx = ((int) $row->bulan) - 1;
            $count = (int) $row->total;
            if (isset($monthlyMap[$kat]) && $idx >= 0 && $idx < 12) {
                $monthlyMap[$kat][$idx] = $count;
                $kategoriTotals[$kat] += $count;
            }
        }

        // 2. Agregasi 4 KPI status PPA (termasuk laporan mobile berkategori 'unset') — 1 query
        $statusCounts = Laporan::ppa()
            ->selectRaw('status, COUNT(*) AS total')
            ->whereYear('created_at', $tahunAktif)
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalMasuk = (int) $statusCounts->sum();
        $totalDiproses = (int) ($statusCounts['diproses'] ?? 0);
        $totalSelesai = (int) ($statusCounts['selesai'] ?? 0);
        $totalDirujuk = (int) ($statusCounts['dirujuk'] ?? 0);

        $totalSelesaiDanDirujukKategori = array_sum($kategoriTotals);

        $series = [];
        $kategoriList = [];
        foreach ($kategoriPpa as $kat) {
            $total = $kategoriTotals[$kat];
            $persen = $totalSelesaiDanDirujukKategori > 0
                ? round(($total / $totalSelesaiDanDirujukKategori) * 100, 1)
                : 0.0;

            $series[] = [
                'label' => $kat,
                'data' => $monthlyMap[$kat],
            ];

            $kategoriList[] = [
                'label' => $kat,
                'total' => $total,
                'persen' => $persen,
            ];
        }

        // 3. 5 laporan terbaru dalam kewenangan instansi PPA (eager load untuk judul_tampil) — 1 query
        $laporanTerbaru = Laporan::forUser($user)
            ->with(['detail_pelapor', 'detail_penerima_manfaat', 'detail_kasus'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        $laporanTerbaruPayload = $laporanTerbaru->map(function (Laporan $laporan) {
            return [
                'id_laporan' => (string) $laporan->id_laporan,
                'judul' => Str::limit((string) $laporan->judul_tampil, 46),
                'kategori' => $laporan->kategori && $laporan->kategori !== 'unset'
                    ? (string) $laporan->kategori
                    : 'Belum Diklasifikasi',
                'status' => (string) $laporan->status,
                'tanggal' => optional($laporan->created_at)->format('d M Y, H:i') ?? '-',
                'detail_url' => route('laporan.show', $laporan->id_laporan),
            ];
        })->values()->all();

        $fingerprint = md5((string) json_encode([
            'tahun' => $tahunAktif,
            'series' => $series,
            'kpi' => [$totalMasuk, $totalDiproses, $totalSelesai, $totalDirujuk],
            'kategori' => $kategoriList,
            'latest' => $laporanTerbaruPayload,
        ]));

        $syncedAt = Carbon::now('Asia/Jakarta')->format('H:i:s') . ' WIB';

        return [
            'tahun_aktif' => $tahunAktif,
            'tahun_list' => $tahunList,
            'bulan' => $bulan,
            'series' => $series,
            'kategori_list' => $kategoriList,
            'total_masuk' => $totalMasuk,
            'total_diproses' => $totalDiproses,
            'total_selesai' => $totalSelesai,
            'total_dirujuk' => $totalDirujuk,
            'laporan_terbaru' => $laporanTerbaru,
            'laporan_terbaru_payload' => $laporanTerbaruPayload,
            'fingerprint' => $fingerprint,
            'synced_at' => $syncedAt,
        ];
    }
}
