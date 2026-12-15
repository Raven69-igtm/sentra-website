<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RujukanLaporan extends Model
{
    use HasFactory;

    protected $table = 'rujukan_laporan';

    /**
     * Daftar instansi tujuan rujukan eksternal PPA.
     *
     * Catatan privasi: PPA dan Dinas Sosial memiliki batas privasi penuh di
     * dalam SENTRA dan tidak saling bertukar data laporan, sehingga Dinas
     * Sosial tidak termasuk dalam daftar instansi rujukan.
     */
    public const INSTANSI_TUJUAN_OPTIONS = [
        'Polres / Kepolisian (Unit PPA)',
        'RSUD / Puskesmas (Layanan Medis & Visum)',
        'Psikolog Klinis / PUSPAGA (Pemulihan Psikologis)',
        'LBH / Lembaga Bantuan Hukum',
        'Rumah Aman / Shelter',
        'Instansi Lainnya',
    ];

    public const JENIS_LAYANAN_OPTIONS = [
        'Layanan Medis & Visum',
        'Pendampingan Hukum / Pidana',
        'Konseling & Pemulihan Psikologis',
        'Perlindungan Sementara / Rumah Aman',
        'Pendampingan Lainnya',
    ];

    protected $fillable = [
        'id_laporan',
        'dirujuk_oleh',
        'nama_petugas',
        'instansi_tujuan',
        'jenis_layanan',
        'nomor_surat',
        'ringkasan_rujukan',
        'catatan_petugas',
        'pesan_pelapor',
        'nama_penandatangan',
        'jabatan_penandatangan',
        'nip_penandatangan',
        'bukti_path',
        'bukti_nama_asli',
        'bukti_uploaded_at',
        'dirujuk_at',
    ];

    protected $casts = [
        'dirujuk_at' => 'datetime',
        'bukti_uploaded_at' => 'datetime',
    ];

    /**
     * Hasilkan nomor surat draf terurut berformat tata naskah dinas
     * (contoh: 463/RJ-001/UPTD-PPA/XI/2026) ketika petugas tidak mengisi
     * nomor surat manual (mis. dari aplikasi SRIKANDI).
     */
    public static function generateNomorSuratDraft(?\Carbon\CarbonInterface $tanggal = null): string
    {
        $now = $tanggal ?? now();
        $romawiBulan = [
            1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV',
            5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII',
            9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII',
        ];
        $bulanRomawi = $romawiBulan[(int) $now->format('n')] ?? 'I';
        $tahun = $now->format('Y');

        $urutan = static::whereYear('dirujuk_at', $tahun)->count() + 1;
        $nomorUrut = str_pad((string) $urutan, 3, '0', STR_PAD_LEFT);

        return "463/RJ-{$nomorUrut}/UPTD-PPA/{$bulanRomawi}/{$tahun}";
    }

    public function hasBukti(): bool
    {
        return ! empty($this->bukti_path);
    }

    public function laporan()
    {
        return $this->belongsTo(Laporan::class, 'id_laporan', 'id_laporan');
    }

    public function petugas()
    {
        return $this->belongsTo(Akun::class, 'dirujuk_oleh', 'id_akun');
    }
}
