<?php

namespace App\Livewire;

use App\Models\ActivityLog;
use App\Models\Akun;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Services\LaporanStatusNotifier;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Lonceng notifikasi panel Admin PPA & Admin Dinsos.
 *
 * Varian ditentukan otomatis dari peran pengguna yang login:
 *   - ppa    → aksen hijau PPA; mendukung aksi Terima Laporan (dengan izin laporan.process_ppa) & Detail Notifikasi
 *   - dinsos → aksen coklat Dinsos; tanpa tombol TERIMA (alur Dinsos: verifikasi di halaman detail laporan PJSRK)
 */
class NotifikasiBell extends Component
{
    /** Panel asal komponen: "ppa" atau "dinsos" (dikunci agar tidak dapat diubah dari klien). */
    #[Locked]
    public string $variant = 'ppa';

    /** Status buka/tutup dropdown notifikasi. */
    public bool $open = false;

    /** Status buka/tutup modal "Daftar Notifikasi". */
    public bool $showAll = false;

    /** ID notifikasi yang sedang ditampilkan pada modal "Detail Notifikasi". */
    public ?int $detailId = null;

    /** Tab filter pada modal daftar notifikasi: "unread" atau "all". */
    public string $filter = 'unread';

    public function mount(?string $variant = null): void
    {
        /** @var Akun|null $user */
        $user = Auth::user();

        if ($user && $user->isAdminDinsos()) {
            $this->variant = 'dinsos';

            return;
        }

        $this->variant = $variant === 'dinsos' ? 'dinsos' : 'ppa';
    }

    public function toggle(): void
    {
        $this->open = ! $this->open;
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function openAll(): void
    {
        $this->open = false;
        $this->detailId = null;
        $this->showAll = true;
    }

    public function closeAll(): void
    {
        $this->showAll = false;
    }

    public function setFilter(string $filter): void
    {
        if (in_array($filter, ['unread', 'all'], true)) {
            $this->filter = $filter;
        }
    }

    /**
     * Buka modal Detail Notifikasi tanpa otomatis mengubah status baca.
     */
    public function lihatDetail(int $idNotif): void
    {
        $notifikasi = $this->baseQuery()->whereKey($idNotif)->first();

        if (! $notifikasi) {
            return;
        }

        $this->open = false;
        $this->detailId = (int) $notifikasi->id_notif;
    }

    public function tutupDetail(): void
    {
        $this->detailId = null;
    }

    /**
     * Tandai satu notifikasi sebagai dibaca.
     */
    public function tandaiDibaca(int $idNotif): void
    {
        $updated = $this->notifikasiQuery()
            ->whereKey($idNotif)
            ->update(['status' => 'dibaca']);

        if ($updated > 0) {
            $this->dispatch(
                'notif-terima',
                message: 'Notifikasi ditandai sudah dibaca.'
            );
        }
    }

    /**
     * Kembalikan notifikasi menjadi belum dibaca sebagai pengingat.
     */
    public function tandaiBelumDibaca(int $idNotif): void
    {
        $updated = $this->baseQuery()
            ->whereKey($idNotif)
            ->where('status', 'dibaca')
            ->update(['status' => 'terkirim']);

        if ($updated > 0) {
            $this->dispatch(
                'notif-terima',
                message: 'Notifikasi ditandai belum dibaca.'
            );
        }
    }

    /**
     * Tandai seluruh notifikasi belum dibaca milik akun saat ini sebagai dibaca.
     */
    public function tandaiSemuaDibaca(): void
    {
        $updated = $this->notifikasiQuery()->update(['status' => 'dibaca']);

        if ($updated > 0) {
            $this->dispatch(
                'notif-terima',
                message: "{$updated} notifikasi ditandai sudah dibaca."
            );
        }
    }

    /**
     * Terima laporan yang dirujuk sebuah notifikasi (khusus Admin PPA dengan izin laporan.process_ppa).
     */
    public function terimaLaporan(int $idNotif): void
    {
        /** @var Akun|null $user */
        $user = Auth::user();

        if ($this->variant !== 'ppa' || ! $user || ! $user->hasPermission('laporan.process_ppa')) {
            return;
        }

        $notifikasi = $this->baseQuery()->whereKey($idNotif)->first();

        if (! $notifikasi) {
            return;
        }

        $idLaporan = $this->laporanIdDari($notifikasi);
        $laporan = $idLaporan
            ? Laporan::with('akun')->forUser($user)->where('id_laporan', $idLaporan)->first()
            : null;

        if (! $laporan) {
            $this->tandaiDibaca($idNotif);

            $this->dispatch(
                'notif-terima',
                message: 'Notifikasi ditandai dibaca. Laporan terkait tidak ditemukan pada ruang lingkup Anda.'
            );

            return;
        }

        if ($laporan->status !== 'dikirim') {
            $this->tandaiDibaca($idNotif);

            $this->dispatch(
                'notif-terima',
                message: "Laporan #{$laporan->id_laporan} sudah berstatus {$this->statusLabel($laporan->status)}."
            );

            return;
        }

        $statusLama = $laporan->status;
        $laporan->status = 'diterima';
        $laporan->save();

        ActivityLog::record(
            'laporan_status',
            "Menerima laporan #{$laporan->id_laporan} melalui notifikasi (→ diterima).",
            'laporan',
            $laporan->id_laporan
        );

        LaporanStatusNotifier::notifyStatusChanged($laporan, $statusLama, 'diterima');

        if ($notifikasi->status !== 'dibaca') {
            $notifikasi->status = 'dibaca';
            $notifikasi->save();
        }

        $this->dispatch(
            'notif-terima',
            message: "Laporan #{$laporan->id_laporan} berhasil diterima!"
        );
    }

    /**
     * Verifikasi laporan PJSRK yang dirujuk notifikasi (khusus Admin Dinsos dengan izin dinsos.laporan.verify).
     */
    public function verifikasiLaporan(int $idNotif): void
    {
        /** @var Akun|null $user */
        $user = Auth::user();

        if ($this->variant !== 'dinsos' || ! $user || ! $user->hasPermission('dinsos.laporan.verify')) {
            return;
        }

        $notifikasi = $this->baseQuery()->whereKey($idNotif)->first();

        if (! $notifikasi) {
            return;
        }

        $idLaporan = $this->laporanIdDari($notifikasi);
        $laporan = $idLaporan
            ? Laporan::with('akun')->forUser($user)->where('id_laporan', $idLaporan)->first()
            : null;

        if (! $laporan) {
            $this->notifikasiQuery()->whereKey($idNotif)->update(['status' => 'dibaca']);

            $this->dispatch(
                'notif-terima',
                message: 'Notifikasi ditandai dibaca. Laporan terkait tidak ditemukan pada ruang lingkup Dinsos.'
            );

            return;
        }

        if (! in_array($laporan->status, ['dikirim', 'diterima'], true)) {
            $this->notifikasiQuery()->whereKey($idNotif)->update(['status' => 'dibaca']);

            $this->dispatch(
                'notif-terima',
                message: "Laporan #{$laporan->id_laporan} sudah berstatus {$this->statusLabel($laporan->status)}."
            );

            return;
        }

        $statusLama = $laporan->status;
        $laporan->status = 'diproses';
        $laporan->save();

        ActivityLog::record(
            'laporan_status',
            "Memverifikasi laporan #{$laporan->id_laporan} melalui notifikasi ({$statusLama} → diproses).",
            'laporan',
            $laporan->id_laporan
        );

        LaporanStatusNotifier::notifyStatusChanged($laporan, $statusLama, 'diproses');

        if ($notifikasi->status !== 'dibaca') {
            $notifikasi->status = 'dibaca';
            $notifikasi->save();
        }

        $this->dispatch(
            'notif-terima',
            message: "Laporan #{$laporan->id_laporan} berhasil diverifikasi dan masuk proses!"
        );
    }

    public function render(): View
    {
        $notifikasi = $this->notifikasiQuery()
            ->orderByDesc('created_at')
            ->orderByDesc('id_notif')
            ->limit(5)
            ->get();

        $count = $this->notifikasiQuery()->count();

        $semua = collect();
        if ($this->showAll) {
            $listQuery = $this->filter === 'all' ? $this->baseQuery() : $this->notifikasiQuery();
            $semua = $listQuery
                ->orderByDesc('created_at')
                ->orderByDesc('id_notif')
                ->limit(50)
                ->get();
        }

        $gabungan = $notifikasi->merge($semua);
        $laporanIds = $this->laporanIdsUntuk($gabungan);
        $canAcceptMap = $this->canAcceptMapUntuk($laporanIds);
        $canVerifyMap = $this->canVerifyMapUntuk($laporanIds);
        $detail = $this->detailId ? $this->buildDetailData($this->detailId) : null;

        return view('livewire.notifikasi-bell', [
            'notifikasi' => $notifikasi,
            'count' => $count,
            'semua' => $semua,
            'laporanIds' => $laporanIds,
            'canAcceptMap' => $canAcceptMap,
            'canVerifyMap' => $canVerifyMap,
            'detail' => $detail,
        ]);
    }

    /**
     * Seluruh notifikasi admin milik akun yang sedang login (terkirim & dibaca).
     */
    private function baseQuery(): Builder
    {
        return Notifikasi::query()
            ->where('id_akun', Auth::id())
            ->where('tipe', 'admin');
    }

    /**
     * Notifikasi milik akun yang sedang login dan belum dibaca.
     */
    private function notifikasiQuery(): Builder
    {
        return $this->baseQuery()->where('status', 'terkirim');
    }

    /**
     * Ekstrak ID laporan dari judul atau pesan notifikasi (mis. "RKN499021670 - Laporan Baru").
     */
    private function laporanIdDari(Notifikasi $notifikasi): ?string
    {
        $judul = (string) $notifikasi->judul;
        $pesan = (string) $notifikasi->pesan;

        if (str_contains($judul, ' - ')) {
            $bagian = explode(' - ', $judul);
            $kandidat = trim($bagian[0]);

            if ($kandidat !== '' && preg_match('/^[A-Za-z0-9_-]{4,30}$/', $kandidat) && str_contains(strtolower($judul), 'laporan')) {
                return $kandidat;
            }
        }

        if (preg_match('/\b(RKN\d+)\b/', $judul . ' ' . $pesan, $m)) {
            return $m[1];
        }

        return null;
    }

    /**
     * Peta id_notif → id_laporan.
     *
     * @param  Collection<int, Notifikasi>  $daftar
     * @return array<int, string|null>
     */
    private function laporanIdsUntuk(Collection $daftar): array
    {
        return $daftar
            ->mapWithKeys(fn (Notifikasi $notifikasi) => [
                $notifikasi->id_notif => $this->laporanIdDari($notifikasi),
            ])
            ->all();
    }

    /**
     * Peta id_notif → bool apakah tombol "Terima" (alur PPA) boleh ditampilkan.
     *
     * @param  array<int, string|null>  $laporanIds
     * @return array<int, bool>
     */
    private function canAcceptMapUntuk(array $laporanIds): array
    {
        /** @var Akun|null $user */
        $user = Auth::user();

        if ($this->variant !== 'ppa' || ! $user || ! $user->hasPermission('laporan.process_ppa')) {
            return [];
        }

        $unik = array_values(array_unique(array_filter($laporanIds)));
        if ($unik === []) {
            return [];
        }

        $statusMap = Laporan::query()
            ->forUser($user)
            ->whereIn('id_laporan', $unik)
            ->pluck('status', 'id_laporan');

        $result = [];
        foreach ($laporanIds as $idNotif => $idLaporan) {
            $result[$idNotif] = $idLaporan !== null && ($statusMap[$idLaporan] ?? null) === 'dikirim';
        }

        return $result;
    }

    /**
     * Peta id_notif → bool apakah tombol "Verifikasi" (alur Dinsos) boleh ditampilkan.
     *
     * @param  array<int, string|null>  $laporanIds
     * @return array<int, bool>
     */
    private function canVerifyMapUntuk(array $laporanIds): array
    {
        /** @var Akun|null $user */
        $user = Auth::user();

        if ($this->variant !== 'dinsos' || ! $user || ! $user->hasPermission('dinsos.laporan.verify')) {
            return [];
        }

        $unik = array_values(array_unique(array_filter($laporanIds)));
        if ($unik === []) {
            return [];
        }

        $statusMap = Laporan::query()
            ->forUser($user)
            ->whereIn('id_laporan', $unik)
            ->pluck('status', 'id_laporan');

        $result = [];
        foreach ($laporanIds as $idNotif => $idLaporan) {
            $status = $idLaporan !== null ? ($statusMap[$idLaporan] ?? null) : null;
            $result[$idNotif] = in_array($status, ['dikirim', 'diterima'], true);
        }

        return $result;
    }

    /**
     * Susun data lengkap untuk modal Detail Notifikasi.
     *
     * @return array<string, mixed>|null
     */
    private function buildDetailData(int $idNotif): ?array
    {
        /** @var Akun|null $user */
        $user = Auth::user();
        $notif = $this->baseQuery()->whereKey($idNotif)->first();

        if (! $notif || ! $user) {
            return null;
        }

        $idLaporan = $this->laporanIdDari($notif);
        $isPesan = stripos((string) $notif->judul, 'Pesan Baru') !== false;
        $jenis = $idLaporan
            ? 'Laporan Baru'
            : ($isPesan ? 'Pesan Baru' : 'Informasi');

        $laporanSummary = null;
        $targetUrl = null;
        $targetLabel = null;
        $canAccept = false;
        $canVerify = false;

        if ($idLaporan) {
            $laporan = Laporan::with(['akun:id_akun,nama,role', 'detail_pelapor'])
                ->forUser($user)
                ->where('id_laporan', $idLaporan)
                ->first();

            if ($laporan) {
                $layananLabel = $laporan->layanan_pjsrk
                    ? (Laporan::LAYANAN_PJSRK[$laporan->layanan_pjsrk] ?? ucwords(str_replace('_', ' ', (string) $laporan->layanan_pjsrk)))
                    : null;

                $pelaporNama = $laporan->isAnonim()
                    ? 'Anonim'
                    : ($laporan->detail_pelapor?->nama_pelapor ?: ($laporan->akun?->nama ?: 'Pelapor'));

                $laporanSummary = [
                    'id_laporan' => $laporan->id_laporan,
                    'kategori_label' => $layananLabel ? 'Layanan PJSRK' : 'Kategori Kasus',
                    'kategori_value' => $layananLabel ?: ($laporan->kategori ?: '-'),
                    'status' => $laporan->status,
                    'status_label' => $this->statusLabel((string) $laporan->status),
                    'tanggal' => $laporan->created_at
                        ? $laporan->created_at->locale('id')->translatedFormat('d M Y, H:i')
                        : '-',
                    'pelapor' => $pelaporNama,
                ];

                if ($this->variant === 'dinsos' && Route::has('dinsos.laporan.show')) {
                    $targetUrl = route('dinsos.laporan.show', $laporan->id_laporan);
                    $targetLabel = 'Buka Laporan';
                    $canVerify = $user->hasPermission('dinsos.laporan.verify')
                        && in_array($laporan->status, ['dikirim', 'diterima'], true);
                } elseif ($this->variant === 'ppa' && Route::has('laporan.show')) {
                    $targetUrl = route('laporan.show', $laporan->id_laporan);
                    $targetLabel = 'Buka Laporan';
                    $canAccept = $user->hasPermission('laporan.process_ppa') && $laporan->status === 'dikirim';
                }
            }
        } elseif ($isPesan && $this->variant === 'ppa' && Route::has('chat.index') && $user->hasPermission('chat.manage')) {
            $targetUrl = route('chat.index');
            $targetLabel = 'Buka Chat Konsultasi';
        }

        $judulTampil = (string) $notif->judul;
        $pesanTampil = (string) $notif->pesan;

        if ($isPesan && preg_match('/^Anda menerima pesan baru dari\s+([^:]+):\s*(.*)$/is', $pesanTampil, $m)) {
            $pengirim = trim($m[1]);
            $isiPesan = trim($m[2]);
            if ($pengirim !== '') {
                $judulTampil = "Pesan dari {$pengirim}";
            }
            if ($isiPesan !== '') {
                $pesanTampil = $isiPesan;
            }
        }

        return [
            'id_notif' => $notif->id_notif,
            'judul' => $judulTampil,
            'pesan' => $pesanTampil,
            'jenis' => $jenis,
            'is_pesan' => $isPesan,
            'is_unread' => $notif->status !== 'dibaca',
            'status_baca' => $notif->status === 'dibaca' ? 'Sudah Dibaca' : 'Belum Dibaca',
            'waktu_lengkap' => $notif->created_at
                ? $notif->created_at->locale('id')->translatedFormat('d M Y, H:i')
                : '-',
            'waktu_relatif' => $notif->created_at
                ? $notif->created_at->locale('id')->diffForHumans()
                : '',
            'laporan' => $laporanSummary,
            'target_url' => $targetUrl,
            'target_label' => $targetLabel,
            'can_accept' => $canAccept,
            'can_verify' => $canVerify,
        ];
    }

    private function statusLabel(string $status): string
    {
        return match (strtolower($status)) {
            'dikirim' => 'Menunggu',
            'diterima' => 'Diterima',
            'diproses' => 'Diproses',
            'selesai' => 'Selesai',
            'dirujuk' => 'Dirujuk',
            'ditolak' => 'Ditolak',
            default => ucfirst($status),
        };
    }
}
