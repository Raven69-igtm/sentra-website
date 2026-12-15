<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\DetailKasus;
use App\Models\DetailPelapor;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\UserMobile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PpaTolakDanArsipLaporanTest extends TestCase
{
    use DatabaseTransactions;

    private function buatAkun(string $role): Akun
    {
        return Akun::create([
            'notelp' => '0811' . random_int(10000000, 99999999),
            'nama' => 'Akun ' . $role,
            'email' => $role . '.' . uniqid() . '@contoh.test',
            'password' => Hash::make('rahasia123'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    private function buatLaporan(string $status = 'dikirim'): array
    {
        $pelaporAkun = UserMobile::create([
            'notelp' => '0812' . random_int(10000000, 99999999),
            'nama' => 'Pelapor Tolak Uji',
            'email' => 'pelapor.tolak.' . uniqid() . '@contoh.test',
            'password' => Hash::make('rahasia123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $penanda = 'UJI-TOLAK-' . uniqid();
        Laporan::create([
            'id_laporan' => 'TEMP-' . random_int(100000, 999999),
            'id_akun' => $pelaporAkun->id_akun,
            'judul' => $penanda,
            'kategori' => 'Kekerasan Fisik',
            'status' => $status,
        ]);

        // Trigger MySQL `before_laporan_insert_id` menimpa id_laporan saat insert
        $laporan = Laporan::where('judul', $penanda)->firstOrFail();

        DetailPelapor::create([
            'id_laporan' => $laporan->id_laporan,
            'nik' => '3518000000007777',
            'nama' => 'Pelapor Uji Arsip',
            'alamat' => 'Jl. Ahmad Yani, Nganjuk',
            'hubungan_dengan_korban' => 'Pelapor / Korban',
            'no_telp' => '081234567890',
        ]);

        DetailKasus::create([
            'id_laporan' => $laporan->id_laporan,
            'tanggal' => '2026-11-27',
            'tempat_kejadian' => 'Nganjuk',
            'kronologi' => 'Kronologi laporan uji.',
        ]);

        return [$laporan, $pelaporAkun];
    }

    public function test_hapus_permanen_laporan_diblokir_untuk_semua_role_dan_tidak_ada_di_ui(): void
    {
        $adminPpa = $this->buatAkun('admin_ppa');
        $adminDinsos = $this->buatAkun('admin_dinsos');
        $superadmin = $this->buatAkun('superadmin');
        [$laporan] = $this->buatLaporan('selesai');

        foreach ([$adminPpa, $adminDinsos, $superadmin] as $actor) {
            $this->actingAs($actor)
                ->delete(route('laporan.destroy', $laporan->id_laporan))
                ->assertForbidden();
        }

        $this->assertNotNull($laporan->fresh(), 'Laporan tidak boleh terhapus permanen oleh role mana pun.');

        // Pastikan tidak ada form/script tombol hapus laporan pada ketiga halaman Admin PPA
        $this->actingAs($adminPpa);
        foreach ([route('laporan_proses'), route('selesai'), route('laporan_cepat')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertDontSee('confirmDelete', false)
                ->assertDontSee('delete-form-', false);
        }
    }

    public function test_admin_ppa_dapat_menolak_laporan_dengan_alasan_dan_tercatat_di_arsip(): void
    {
        $adminPpa = $this->buatAkun('admin_ppa');
        $adminDinsos = $this->buatAkun('admin_dinsos');
        [$laporan, $pelaporAkun] = $this->buatLaporan('dikirim');

        // 1. Validasi alasan_penolakan wajib diisi
        $this->actingAs($adminPpa)
            ->putJson(route('laporan.tolak', $laporan->id_laporan), [], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['alasan_penolakan']);

        // 2. Admin Dinsos dilarang menolak laporan PPA
        $this->actingAs($adminDinsos)
            ->putJson(route('laporan.tolak', $laporan->id_laporan), [
                'alasan_penolakan' => 'Dinsos mencoba menolak PPA.',
            ], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertForbidden();

        // 3. Admin PPA menolak dengan alasan valid
        $alasan = 'Laporan duplikat dengan tiket sebelumnya dan data tidak valid.';
        $this->actingAs($adminPpa)
            ->putJson(route('laporan.tolak', $laporan->id_laporan), [
                'alasan_penolakan' => $alasan,
            ], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'ditolak');

        $laporan->refresh();
        $this->assertSame('ditolak', $laporan->status);
        $this->assertSame($alasan, $laporan->alasan_penolakan);

        // Notifikasi mobile status ditolak tercipta untuk pelapor non-anonim
        $this->assertTrue(
            Notifikasi::where('id_akun', $pelaporAkun->id_akun)
                ->where('tipe', 'user')
                ->where('judul', "{$laporan->id_laporan} - Laporan Ditolak")
                ->exists()
        );

        // Keluar dari antrean aktif /laporan (cek koleksi view agar tidak terpengaruh bel notifikasi navbar)
        $this->get(route('laporan_proses'))
            ->assertOk()
            ->assertViewHas('laporan', fn ($items) => ! $items->contains('id_laporan', $laporan->id_laporan));

        // Tidak tampil pada default /laporan_selesai (selesai saja), tetapi tampil di ?status=ditolak & ?status=semua
        $this->get(route('selesai'))
            ->assertOk()
            ->assertViewHas('laporan', fn ($items) => ! $items->contains('id_laporan', $laporan->id_laporan));

        $this->get(route('selesai', ['status' => 'ditolak']))
            ->assertOk()
            ->assertViewHas('laporan', fn ($items) => $items->contains('id_laporan', $laporan->id_laporan))
            ->assertSee($laporan->id_laporan);

        $this->get(route('selesai', ['status' => 'semua']))
            ->assertOk()
            ->assertViewHas('laporan', fn ($items) => $items->contains('id_laporan', $laporan->id_laporan))
            ->assertSee($laporan->id_laporan);

        // Preview menampilkan alasan penolakan
        $this->get(route('laporan.preview', $laporan->id_laporan))
            ->assertOk()
            ->assertSee('Alasan Penolakan')
            ->assertSee($alasan);

        $this->get(route('laporan.show', $laporan->id_laporan))
            ->assertOk()
            ->assertSee('Alasan Penolakan')
            ->assertSee($alasan);

        // Laporan ditolak TIDAK mencemari Rekapan PPA
        $this->get(route('rekapan'))
            ->assertOk()
            ->assertViewHas('dataLaporan', fn ($items) => ! $items->contains('id_laporan', $laporan->id_laporan));
    }

    public function test_laporan_dirujuk_atau_selesai_tidak_dapat_ditolak(): void
    {
        $adminPpa = $this->buatAkun('admin_ppa');
        [$laporanDirujuk] = $this->buatLaporan('dirujuk');
        [$laporanSelesai] = $this->buatLaporan('selesai');

        $this->actingAs($adminPpa);

        foreach ([$laporanDirujuk, $laporanSelesai] as $target) {
            $statusAwal = $target->status;
            $this->putJson(route('laporan.tolak', $target->id_laporan), [
                'alasan_penolakan' => 'Mencoba menolak status akhir/dirujuk.',
            ], ['X-Requested-With' => 'XMLHttpRequest'])
                ->assertStatus(422)
                ->assertJsonPath('success', false);

            $this->assertSame($statusAwal, $target->fresh()->status);
        }
    }
}
