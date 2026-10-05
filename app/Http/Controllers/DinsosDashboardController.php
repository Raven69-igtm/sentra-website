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

class DinsosDashboardController extends Controller
{
    public function index(Request $request)
    {
        $tahunAktif = $this->resolveTahun($request);
        $data = $this->buildDashboardData($tahunAktif, Auth::user());

        return view('backend.dinsos.dashboard', $data);
    }

    /**
     * Endpoint JSON ringan untuk pembaruan realtime (polling 5 detik)
     * grafik PJSRK, KPI, sebaran layanan & status, serta laporan terbaru Admin Dinsos.
     */
    public function stats(Request $request): JsonResponse
    {
        if (! Auth::check() || ! Auth::user()->isAdminDinsos()) {
            abort(403, 'Akses statistik dashboard Dinsos hanya untuk Admin Dinsos.');
        }

        $tahunAktif = $this->resolveTahun($request);
        $data = $this->buildDashboardData($tahunAktif, Auth::user());

        return response()->json([
            'tahun_aktif' => $data['tahun_aktif'],
            'bulan' => $data['bulan'],
            'series' => $data['series'],
            'kpi' => [
                'total_laporan' => $data['totalLaporan'],
                'menunggu_verifikasi' => $data['menungguVerifikasi'],
                'sedang_diproses' => $data['sedangDiproses'],
                'selesai' => $data['selesai'],
                'ditolak' => $data['ditolak'],
            ],
            'layanan_list' => $data['layanan_list'],
            'status_ringkas' => $data['status_ringkas'],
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
     * Kumpulkan seluruh metrik Dashboard Admin Dinsos hanya dalam 3 query agregasi
     * ringan dan terisolasi penuh pada kewenangan Admin Dinsos (Laporan::forUser).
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
        $layananKeys = array_keys(Laporan::LAYANAN_PJSRK);

        // 1. Agregasi bulanan per 3 layanan PJSRK untuk tahun aktif (laporan legacy tanpa layanan_pjsrk masuk permasalahan_sosial) — 1 query
        $monthlyRows = Laporan::query()
            ->forUser($user)
            ->selectRaw("MONTH(created_at) AS bulan, COALESCE(layanan_pjsrk, 'permasalahan_sosial') AS layanan, COUNT(*) AS total")
            ->whereYear('created_at', $tahunAktif)
            ->groupBy(DB::raw('MONTH(created_at)'), DB::raw("COALESCE(layanan_pjsrk, 'permasalahan_sosial')"))
            ->get();

        $monthlyMap = [];
        $layananCounts = [];
        foreach ($layananKeys as $key) {
            $monthlyMap[$key] = array_fill(0, 12, 0);
            $layananCounts[$key] = 0;
        }

        foreach ($monthlyRows as $row) {
            $layanan = array_key_exists((string) $row->layanan, $monthlyMap)
                ? (string) $row->layanan
                : 'permasalahan_sosial';
            $idx = ((int) $row->bulan) - 1;
            $count = (int) $row->total;
            if ($idx >= 0 && $idx < 12) {
                $monthlyMap[$layanan][$idx] += $count;
                $layananCounts[$layanan] += $count;
            }
        }

        // 2. Agregasi status laporan Dinsos pada tahun aktif — 1 query
        $statusCounts = Laporan::query()
            ->forUser($user)
            ->selectRaw('status, COUNT(*) AS total')
            ->whereYear('created_at', $tahunAktif)
            ->groupBy('status')
            ->pluck('total', 'status');

        $totalLaporan = (int) $statusCounts->sum();
        $menungguVerifikasi = (int) (($statusCounts['dikirim'] ?? 0) + ($statusCounts['diterima'] ?? 0));
        $sedangDiproses = (int) ($statusCounts['diproses'] ?? 0);
        $selesai = (int) ($statusCounts['selesai'] ?? 0);
        $ditolak = (int) ($statusCounts['ditolak'] ?? 0);

        $persen = static function (int $jumlah) use ($totalLaporan): float {
            return $totalLaporan > 0 ? round(($jumlah / $totalLaporan) * 100, 1) : 0.0;
        };

        $series = [];
        $layananList = [];
        $totalLayanan = array_sum($layananCounts);
        foreach ($layananKeys as $key) {
            $label = Laporan::LAYANAN_PJSRK[$key] ?? $key;
            $jumlah = $layananCounts[$key];
            $series[] = [
                'key' => $key,
                'label' => $label,
                'data' => $monthlyMap[$key],
            ];
            $layananList[] = [
                'key' => $key,
                'label' => $label,
                'total' => $jumlah,
                'persen' => $totalLayanan > 0 ? round(($jumlah / $totalLayanan) * 100, 1) : 0.0,
            ];
        }

        $statusRingkas = [
            ['label' => 'Menunggu verifikasi', 'jumlah' => $menungguVerifikasi, 'persen' => $persen($menungguVerifikasi), 'class' => 'is-amber'],
            ['label' => 'Sedang diproses', 'jumlah' => $sedangDiproses, 'persen' => $persen($sedangDiproses), 'class' => 'is-blue'],
            ['label' => 'Selesai', 'jumlah' => $selesai, 'persen' => $persen($selesai), 'class' => 'is-green'],
            ['label' => 'Ditolak', 'jumlah' => $ditolak, 'persen' => $persen($ditolak), 'class' => 'is-rose'],
        ];

        // 3. 8 laporan terbaru dalam kewenangan Admin Dinsos — 1 query
        $laporanTerbaru = Laporan::query()
            ->forUser($user)
            ->with(['detail_pelapor', 'detail_kasus', 'detail_pjsrk'])
            ->latest('created_at')
            ->limit(8)
            ->get();

        $laporanTerbaruPayload = $laporanTerbaru->map(function (Laporan $item) {
            return [
                'id_laporan' => (string) $item->id_laporan,
                'judul' => Str::limit((string) $item->judul_tampil, 42),
                'layanan' => $item->layanan_label !== '-' ? (string) $item->layanan_label : '-',
                'kecamatan' => (string) $item->kecamatan_tampil,
                'tanggal' => optional($item->created_at)->format('d M Y') ?? '-',
                'status' => (string) $item->status,
                'detail_url' => route('dinsos.laporan.show', $item->id_laporan),
            ];
        })->values()->all();

        $fingerprint = md5((string) json_encode([
            'tahun' => $tahunAktif,
            'series' => $series,
            'kpi' => [$totalLaporan, $menungguVerifikasi, $sedangDiproses, $selesai, $ditolak],
            'layanan' => $layananList,
            'latest' => $laporanTerbaruPayload,
        ]));

        $syncedAt = Carbon::now('Asia/Jakarta')->format('H:i:s') . ' WIB';

        return [
            'tahun_aktif' => $tahunAktif,
            'tahun_list' => $tahunList,
            'bulan' => $bulan,
            'series' => $series,
            'totalLaporan' => $totalLaporan,
            'menungguVerifikasi' => $menungguVerifikasi,
            'sedangDiproses' => $sedangDiproses,
            'selesai' => $selesai,
            'ditolak' => $ditolak,
            'layananCounts' => $layananCounts,
            'layananMaks' => max($layananCounts) ?: 1,
            'layanan_list' => $layananList,
            'status_ringkas' => $statusRingkas,
            'laporanTerbaru' => $laporanTerbaru,
            'laporan_terbaru_payload' => $laporanTerbaruPayload,
            'fingerprint' => $fingerprint,
            'synced_at' => $syncedAt,
        ];
    }
}
