<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\DetailKasus;
use App\Models\DetailPelapor;
use App\Models\DetailPenerimaManfaat;
use App\Models\Laporan;
use App\Models\RujukanLaporan;
use App\Models\UserMobile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PpaRujukanSuratTest extends TestCase
{
    use DatabaseTransactions;

    private function buatAdmin(string $role): Akun
    {
        return Akun::create([
            'notelp' => '0811' . random_int(10000000, 99999999),
            'nama' => 'Petugas ' . $role,
            'email' => $role . '.' . uniqid() . '@contoh.test',
            'password' => Hash::make('rahasia123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function buatLaporanDiproses(): array
    {
        $pelaporAkun = UserMobile::create([
            'notelp' => '0812' . random_int(10000000, 99999999),
            'nama' => 'Pelapor Surat Uji',
            'email' => 'pelapor.surat.' . uniqid() . '@contoh.test',
            'password' => Hash::make('rahasia123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $penanda = 'UJI-SURAT-' . uniqid();
        Laporan::create([
            'id_laporan' => 'TEMP-' . random_int(100000, 999999),
            'id_akun' => $pelaporAkun->id_akun,
            'judul' => $penanda,
            'kategori' => 'Kekerasan Fisik',
            'status' => 'diproses',
        ]);

        // Trigger MySQL `before_laporan_insert_id` menimpa id_laporan saat insert
        $laporan = Laporan::where('judul', $penanda)->firstOrFail();
        $idLaporan = $laporan->id_laporan;

        DetailPelapor::create([
            'id_laporan' => $idLaporan,
            'nik' => '3518000000009999',
            'nama' => 'Budi Pelapor Uji',
            'alamat' => 'Jl. Mawar No. 10, Nganjuk',
            'hubungan_dengan_korban' => 'Keluarga',
            'no_telp' => '081234567890',
        ]);

        DetailPenerimaManfaat::create([
            'id_laporan' => $idLaporan,
            'nik' => '3518000000008888',
            'nama' => 'Siti Korban Surat',
            'tempat_lahir' => 'Nganjuk',
            'tanggal_lahir' => '2005-04-12',
            'umur' => 21,
            'jenis_kelamin' => 'Perempuan',
            'alamat' => 'Desa Loceret, Nganjuk',
            'notelp' => '081999888777',
        ]);

        DetailKasus::create([
            'id_laporan' => $idLaporan,
            'tanggal' => '2026-11-25',
            'waktu_kejadian' => '15:30:00',
            'tempat_kejadian' => 'Kecamatan Loceret, Nganjuk',
            'kronologi' => 'Kronologi awal kejadian kekerasan fisik untuk asesmen layanan medis.',
        ]);

        return [$laporan, $pelaporAkun];
    }

    public function test_rujuk_auto_nomor_surat_cetak_surat_aman_dan_upload_bukti_privat(): void
    {
        Storage::fake('local');

        $adminPpa = $this->buatAdmin('admin_ppa');
        $adminDinsos = $this->buatAdmin('admin_dinsos');
        [$laporan] = $this->buatLaporanDiproses();

        // 1. Admin PPA merujuk tanpa mengisi nomor_surat dan tanpa ringkasan_rujukan -> otomatis terisi
        $this->actingAs($adminPpa);
        $rujukResp = $this->putJson("/laporan/{$laporan->id_laporan}/rujuk", [
            'instansi_tujuan' => 'RSUD / Puskesmas (Layanan Medis & Visum)',
            'jenis_layanan' => 'Layanan Medis & Visum',
            'catatan_petugas' => 'RAHASIA-INTERNAL-PETUGAS-JANGAN-BOCOR',
            'pesan_pelapor' => 'Petugas akan mendampingi jadwal visum besok pagi.',
        ], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('has_bukti', false);

        $rujukanId = $rujukResp->json('rujukan_id');
        $nomorSurat = $rujukResp->json('nomor_surat');
        $this->assertNotEmpty($rujukanId);
        $this->assertMatchesRegularExpression('/^463\/RJ-\d{3}\/UPTD-PPA\/[IVX]+\/\d{4}$/', $nomorSurat);
        $this->assertNotEmpty($rujukResp->json('surat_url'));

        // 2. Halaman Cetak / Simpan PDF Surat Pengantar Rujukan tampil rapi & aman
        $this->get(route('laporan.rujukan.surat', [$laporan->id_laporan, $rujukanId]))
            ->assertOk()
            ->assertSee('PEMERINTAH KABUPATEN NGANJUK')
            ->assertSee('RAHASIA / PENTING')
            ->assertSee($nomorSurat)
            ->assertSee('RSUD / Puskesmas (Layanan Medis & Visum)')
            ->assertSee('Siti Korban Surat')
            ->assertSee('3518000000008888') // NIK terdekripsi
            ->assertSee('Kronologi awal kejadian kekerasan fisik untuk asesmen layanan medis.')
            ->assertDontSee('RAHASIA-INTERNAL-PETUGAS-JANGAN-BOCOR');

        // 3. Unggah bukti susulan (PDF) -> tersimpan di disk lokal privat, bukan public
        $pdfDummy = UploadedFile::fake()->create('tanda-terima-rsud.pdf', 120, 'application/pdf');
        $uploadResp = $this->postJson(
            route('laporan.rujukan.bukti.upload', [$laporan->id_laporan, $rujukanId]),
            ['file_bukti' => $pdfDummy],
            ['X-Requested-With' => 'XMLHttpRequest']
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('bukti_nama_asli', 'tanda-terima-rsud.pdf');

        $rujukan = RujukanLaporan::findOrFail($rujukanId);
        $this->assertTrue($rujukan->hasBukti());
        Storage::disk('local')->assertExists($rujukan->bukti_path);

        // 4. Admin PPA dapat mengakses/melihat berkas bukti privat
        $this->get(route('laporan.rujukan.bukti.show', [$laporan->id_laporan, $rujukanId]))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        // 5. File ilegal (.php / .exe) ditolak validasi 422
        $badFile = UploadedFile::fake()->create('malware.php', 10, 'application/x-httpd-php');
        $this->postJson(
            route('laporan.rujukan.bukti.upload', [$laporan->id_laporan, $rujukanId]),
            ['file_bukti' => $badFile],
            ['X-Requested-With' => 'XMLHttpRequest']
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['file_bukti']);

        // 6. API Mobile track-report TIDAK membocorkan catatan_petugas maupun bukti_path
        $trackResp = $this->postJson('/api/track-report', ['id_laporan' => $laporan->id_laporan])
            ->assertOk();
        $rujukanMobile = $trackResp->json('laporan.rujukan.0');
        $this->assertArrayNotHasKey('catatan_petugas', $rujukanMobile);
        $this->assertArrayNotHasKey('bukti_path', $rujukanMobile);
        $this->assertArrayNotHasKey('ringkasan_rujukan', $rujukanMobile);

        // 7. Admin Dinsos dilarang mengakses surat, mengunggah bukti, atau melihat bukti rujukan PPA (403)
        $this->actingAs($adminDinsos);
        $this->get(route('laporan.rujukan.surat', [$laporan->id_laporan, $rujukanId]))
            ->assertForbidden();
        $this->get(route('laporan.rujukan.bukti.show', [$laporan->id_laporan, $rujukanId]))
            ->assertForbidden();
        $this->post(route('laporan.rujukan.bukti.upload', [$laporan->id_laporan, $rujukanId]), [
            'file_bukti' => UploadedFile::fake()->create('coba.pdf', 10, 'application/pdf'),
        ])->assertForbidden();
    }

    public function test_rujuk_dengan_nomor_manual_ringkasan_kustom_dan_bukti_langsung(): void
    {
        Storage::fake('local');

        $adminPpa = $this->buatAdmin('admin_ppa');
        [$laporan] = $this->buatLaporanDiproses();

        $this->actingAs($adminPpa);
        $jpgDummy = UploadedFile::fake()->create('surat-stempel.jpg', 80, 'image/jpeg');

        $resp = $this->put(
            route('laporan.rujuk', $laporan->id_laporan),
            [
                'instansi_tujuan' => 'Polres / Kepolisian (Unit PPA)',
                'jenis_layanan' => 'Pendampingan Hukum / Pidana',
                'nomor_surat' => '463/SRIKANDI-99/UPTD-PPA/XI/2026',
                'ringkasan_rujukan' => 'Ringkasan kustom khusus untuk Unit PPA Polres Nganjuk.',
                'file_bukti' => $jpgDummy,
            ],
            ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json']
        )
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('nomor_surat', '463/SRIKANDI-99/UPTD-PPA/XI/2026')
            ->assertJsonPath('has_bukti', true);

        $rujukanId = $resp->json('rujukan_id');
        $rujukan = RujukanLaporan::findOrFail($rujukanId);
        Storage::disk('local')->assertExists($rujukan->bukti_path);

        $this->get(route('laporan.rujukan.surat', [$laporan->id_laporan, $rujukanId]))
            ->assertOk()
            ->assertSee('463/SRIKANDI-99/UPTD-PPA/XI/2026')
            ->assertSee('Ringkasan kustom khusus untuk Unit PPA Polres Nganjuk.')
            ->assertSee('1 (Satu) Berkas');
    }
}
