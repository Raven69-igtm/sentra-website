<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Laporan extends Model
{
    use HasFactory;

    protected $table = 'laporan';
    protected $primaryKey = 'id_laporan';
    protected $keyType = 'string';
    public $incrementing = false; 
    public $timestamps = true;

    public const PPA_CATEGORIES = [
        'Kekerasan Fisik',
        'Kekerasan Psikis',
        'Kekerasan Seksual',
        'Eksploitasi',
        'TPPO',
    ];

    public const DINSOS_CATEGORIES = [
        'Penelantaran',
        'Lainnya',
    ];

    public const LAYANAN_PJSRK = [
        'rehabilitasi_sosial' => 'Rehabilitasi Sosial',
        'pengaduan_bencana' => 'Pengaduan Bencana',
        'permasalahan_sosial' => 'Permasalahan Sosial',
    ];

    /**
     * Pilihan baku form PPA — diselaraskan 100% dengan aplikasi Mobile
     * (`lib/features/report/views/report_screen.dart`).
     */
    public const HUBUNGAN_KORBAN_OPTIONS = [
        'Pelapor / Korban',
        'Orang tua',
        'Wali',
        'Keluarga',
        'Saudara',
        'Teman',
        'Lainnya',
    ];

    public const JENIS_KELAMIN_OPTIONS = [
        'Laki-laki',
        'Perempuan',
    ];

    public const AGAMA_OPTIONS = [
        'Islam',
        'Kristen',
        'Katolik',
        'Hindu',
        'Buddha',
        'Konghucu',
        'Lainnya',
    ];

    public const PENDIDIKAN_PENERIMA_OPTIONS = [
        'Tidak Sekolah',
        'SD',
        'SMP',
        'SMA',
        'Diploma',
        'S1',
        'S2',
        'S3',
        'Lainnya',
    ];

    public const PENDIDIKAN_ANAK_OPTIONS = [
        'Tidak Sekolah',
        'PAUD',
        'TK',
        'SD',
        'SMP',
        'SMA',
        'Lainnya',
    ];

    public const STATUS_ANAK_OPTIONS = [
        'Anak Kandung',
        'Anak Angkat',
    ];

    /**
     * Laporan yang termasuk kategori PPA, termasuk laporan mobile yang
     * tersimpan dengan kategori 'unset' dan belum memiliki layanan PJSRK.
     */
    public function scopePpa(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereIn('kategori', self::PPA_CATEGORIES)
                ->orWhere(function (Builder $mobile) {
                    $mobile->where('kategori', 'unset')
                        ->whereNull('layanan_pjsrk');
                });
        });
    }

    protected $fillable = [
        'id_laporan',
        'id_akun',
        'judul',
        'kecamatan',
        'kategori',
        'layanan_pjsrk',
        'status',
        'alasan_penolakan',
    ];

    public function akun()
    {
        return $this->belongsTo(Akun::class, 'id_akun', 'id_akun');
    }

    /**
     * True bila laporan dikirim tanpa login (Laporan Cepat anonim) dan
     * tercatat di akun penampung `guest` (`anonim@sentra.local`).
     */
    public function isAnonim(): bool
    {
        $akun = $this->relationLoaded('akun') ? $this->akun : $this->akun()->first();
        if (! $akun) {
            return true;
        }

        return ($akun->role ?? null) === 'guest'
            || ($akun->email ?? null) === 'anonim@sentra.local';
    }

    public function detail_pelapor()
    {
        return $this->hasOne(DetailPelapor::class, 'id_laporan', 'id_laporan');
    }

    
    public function detail_penerima_manfaat()
    {
        return $this->hasOne(DetailPenerimaManfaat::class, 'id_laporan', 'id_laporan');
    }

    
    public function detail_terlapor()
    {
        return $this->hasOne(DetailTerlapor::class, 'id_laporan', 'id_laporan');
    }

    
    public function detail_kasus()
    {
        return $this->hasOne(DetailKasus::class, 'id_laporan', 'id_laporan');
    }

    // Detail khusus laporan PJSRK (bencana/rehabilitasi/permasalahan sosial).
    // Relasi ini dipakai DinsosLaporanController untuk menampilkan badge layanan,
    // lokasi, dan status rahasia pada daftar serta detail laporan Dinsos.
    public function detail_pjsrk()
    {
        return $this->hasOne(DetailPjsrk::class, 'id_laporan', 'id_laporan');
    }

    /**
     * Riwayat rujukan eksternal oleh Admin PPA (mendukung multi-rujukan paralel
     * dan tetap tersimpan permanen meski laporan sudah berstatus 'selesai').
     */
    public function rujukan()
    {
        return $this->hasMany(RujukanLaporan::class, 'id_laporan', 'id_laporan')
            ->orderByDesc('dirujuk_at')
            ->orderByDesc('id');
    }

    /**
     * Laporan yang dikirim lewat fitur "Laporan Cepat" di mobile.
     *
     * Alur data: mobile (PppaQuickReportScreen) → POST /api/laporan-cepat →
     * LaporanControllerMobile::quickAccess. Endpoint itu selalu menulis
     * kategori 'unset', layanan_pjsrk NULL, dan TIDAK membuat penerima
     * manfaat. Laporan PPA biasa (POST /api/post-report) selalu membuat
     * penerima manfaat, sehingga kombinasi berikut memisahkan keduanya.
     *
     * Dipakai bersama forUser() agar tetap terbatas pada instansi PPA.
     */
    public function scopeLaporanCepat($query)
    {
        return $query->where('kategori', 'unset')
            ->whereNull('layanan_pjsrk')
            ->whereDoesntHave('detail_penerima_manfaat');
    }

    /**
     * Laporan yang dikirim lewat form "Laporan Cepat" layanan PJSRK di mobile.
     *
     * Alur data: mobile (FormBencanaAlam/FormRehabilitasiSosial/
     * FormPermasalahanSosial) → POST /api/pjsrk/cepat →
     * PjsrkControllerMobile::storeCepat.
     *
     * Penanda sumbernya: layanan_pjsrk terisi TAPI tidak ada baris
     * detail_pjsrk. Alur PJSRK lengkap (3 langkah) selalu membuat
     * detail_pjsrk, sedangkan form cepat hanya mengirim data pelapor +
     * detail kasus. Laporan cepat PPA tidak ikut karena layanan_pjsrk NULL.
     *
     * Dipakai bersama forUser() agar tetap terbatas pada instansi Dinsos.
     */
    public function scopeLaporanCepatPjsrk($query)
    {
        return $query->whereNotNull('layanan_pjsrk')
            ->whereDoesntHave('detail_pjsrk');
    }

    /**
     * Laporan yang berasal dari Dinsos sendiri: layanan PJSRK atau kategori
     * legacy Dinsos. PPA dan Dinsos terisolasi penuh demi privasi korban.
     */
    public function scopeLaporanDinsos($query)
    {
        return $query->where(function ($q) {
            $q->whereIn('layanan_pjsrk', array_keys(self::LAYANAN_PJSRK))
                ->orWhere(function ($legacy) {
                    $legacy->whereNull('layanan_pjsrk')
                        ->whereIn('kategori', self::DINSOS_CATEGORIES);
                });
        });
    }

    public function scopeForUser($query, $user)
    {
        // Superadmin hanya memantau aktivitas (audit) — tidak membaca isi laporan.
        if (!$user || (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())) {
            return $query->whereRaw('1 = 0');
        }

        if (method_exists($user, 'isAdminPPA') && $user->isAdminPPA()) {
            return $query->where(function ($q) {
                $q->whereIn('kategori', self::PPA_CATEGORIES)
                    // Laporan dari form PPA mobile belum memilih kategori.
                    ->orWhere(function ($mobile) {
                        $mobile->where('kategori', 'unset')
                            ->whereNull('layanan_pjsrk');
                    });
            });
        }

        // Batas privasi penuh: Admin Dinsos hanya melihat laporan wilayah Dinsos
        // (PJSRK & kategori legacy Dinsos), tidak pernah melihat laporan PPA
        // termasuk yang berstatus 'dirujuk'.
        if (method_exists($user, 'isAdminDinsos') && $user->isAdminDinsos()) {
            return $query->where(function ($q) {
                $q->whereIn('layanan_pjsrk', array_keys(self::LAYANAN_PJSRK))
                    ->orWhere(function ($legacy) {
                        $legacy->whereNull('layanan_pjsrk')
                            ->whereIn('kategori', self::DINSOS_CATEGORIES);
                    });
            });
        }

        // Default untuk user pelapor: laporan miliknya sendiri
        return $query->where('id_akun', $user->id_akun ?? 0);
    }

    /**
     * Cek apakah laporan boleh diakses oleh user tertentu.
     */
    public function isVisibleTo($user): bool
    {
        if (!$user) {
            return false;
        }

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            // Superadmin hanya memantau aktivitas — tidak melihat laporan.
            return false;
        }

        if (method_exists($user, 'isAdminPPA') && $user->isAdminPPA()) {
            return in_array($this->kategori, self::PPA_CATEGORIES, true)
                || ($this->kategori === 'unset' && empty($this->layanan_pjsrk));
        }

        if (method_exists($user, 'isAdminDinsos') && $user->isAdminDinsos()) {
            return in_array($this->layanan_pjsrk, array_keys(self::LAYANAN_PJSRK), true)
                || (empty($this->layanan_pjsrk) && in_array($this->kategori, self::DINSOS_CATEGORIES, true));
        }

        return $this->id_akun === ($user->id_akun ?? null);
    }

    public function getLayananLabelAttribute(): string
    {
        return self::LAYANAN_PJSRK[$this->layanan_pjsrk] ?? '-';
    }

    public function getJudulTampilAttribute(): string
    {
        if (!empty($this->judul)) {
            return $this->judul;
        }

        $kronologi = trim((string) optional($this->detail_kasus)->kronologi);

        if ($kronologi !== '') {
            return \Illuminate\Support\Str::limit($kronologi, 60);
        }

        return 'Laporan ' . ($this->kategori ?: 'Sosial');
    }

    public function getKecamatanTampilAttribute(): string
    {
        if (!empty($this->kecamatan)) {
            return $this->kecamatan;
        }

        $tempat = trim((string) optional($this->detail_kasus)->tempat_kejadian);

        if ($tempat !== '') {
            return $tempat;
        }

        $alamat = trim((string) optional($this->detail_pelapor)->alamat);

        return $alamat !== '' ? $alamat : '-';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'dikirim' => 'Menunggu',
            'diterima' => 'Menunggu Verifikasi',
            'diproses' => 'Diproses',
            'selesai' => 'Selesai',
            'ditolak' => 'Ditolak',
            'dirujuk' => 'Dirujuk',
            default => ucfirst((string) $this->status),
        };
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'dikirim', 'diterima' => 'is-waiting',
            'diproses' => 'is-process',
            'selesai' => 'is-done',
            'ditolak' => 'is-rejected',
            'dirujuk' => 'is-referred',
            default => 'is-neutral',
        };
    }

}


