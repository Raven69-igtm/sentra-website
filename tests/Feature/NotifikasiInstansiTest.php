<?php

namespace Tests\Feature;

use App\Livewire\NotifikasiBell;
use App\Models\Akun;
use App\Models\Laporan;
use App\Models\Notifikasi;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class NotifikasiInstansiTest extends TestCase
{
    use DatabaseTransactions;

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

    private function buatLaporan(Akun $pelapor, string $kategori, ?string $layanan, string $status = 'dikirim'): Laporan
    {
        $penanda = 'UJI-NOTIF-' . Str::upper(Str::random(8));

        Laporan::create([
            'id_laporan' => 'TEMP-' . Str::upper(Str::random(8)),
            'id_akun' => $pelapor->id_akun,
            'judul' => $penanda,
            'kategori' => $kategori,
            'layanan_pjsrk' => $layanan,
            'status' => $status,
        ]);

        $id = DB::table('laporan')->where('judul', $penanda)->value('id_laporan');
        $this->assertNotNull($id);

        return Laporan::findOrFail($id);
    }

    public function test_admin_dinsos_memakai_shortcut_verifikasi_bukan_terima_ppa(): void
    {
        $dinsos = $this->makeUser('admin_dinsos');
        $pelapor = $this->makeUser('user');
        $laporan = $this->buatLaporan($pelapor, 'Penelantaran', 'rehabilitasi_sosial', 'dikirim');

        $notif = Notifikasi::where('id_akun', $dinsos->id_akun)
            ->where('tipe', 'admin')
            ->where('judul', 'like', $laporan->id_laporan . '%')
            ->firstOrFail();

        $component = Livewire::actingAs($dinsos)
            ->test(NotifikasiBell::class)
            ->assertSet('variant', 'dinsos')
            ->assertSee('is-dinsos', false)
            ->assertSee('Verifikasi')
            ->assertSee('Detail')
            ->assertDontSee('terimaLaporan(', false)
            ->call('terimaLaporan', $notif->id_notif);

        // Memanggil terimaLaporan (PPA) tidak boleh mengubah laporan Dinsos
        $this->assertSame('dikirim', $laporan->fresh()->status);

        // Memanggil verifikasiLaporan (Dinsos) mengubah dikirim -> diproses + menandai dibaca + kirim notif pelapor
        $component->call('verifikasiLaporan', $notif->id_notif);

        $this->assertSame('diproses', $laporan->fresh()->status);
        $this->assertSame('dibaca', $notif->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'akun_id' => $dinsos->id_akun,
            'activity_type' => 'laporan_status',
            'reference' => $laporan->id_laporan,
        ]);
        $this->assertTrue(
            Notifikasi::where('id_akun', $pelapor->id_akun)
                ->where('tipe', 'user')
                ->where('judul', "{$laporan->id_laporan} - Laporan Dalam Proses")
                ->exists()
        );
    }

    public function test_admin_ppa_dapat_menerima_laporan_ppa_dan_gagal_menerima_atau_verifikasi_laporan_dinsos(): void
    {
        $ppa = $this->makeUser('admin_ppa');
        $pelapor = $this->makeUser('user');

        $laporanPpa = $this->buatLaporan($pelapor, 'Kekerasan Fisik', null, 'dikirim');
        $laporanDinsos = $this->buatLaporan($pelapor, 'Penelantaran', 'pengaduan_bencana', 'dikirim');

        $notifPpa = Notifikasi::where('id_akun', $ppa->id_akun)
            ->where('tipe', 'admin')
            ->where('judul', 'like', $laporanPpa->id_laporan . '%')
            ->firstOrFail();

        // Notifikasi buatan yang merujuk ke laporan Dinsos (di luar scope PPA)
        $notifSalahScope = Notifikasi::create([
            'id_akun' => $ppa->id_akun,
            'judul' => $laporanDinsos->id_laporan . ' - Laporan Baru',
            'pesan' => "Laporan baru dengan ID {$laporanDinsos->id_laporan} telah dibuat",
            'tipe' => 'admin',
            'status' => 'terkirim',
        ]);

        Livewire::actingAs($ppa)
            ->test(NotifikasiBell::class)
            ->assertSet('variant', 'ppa')
            ->assertSee('is-ppa', false)
            ->assertSee('Terima')
            ->assertDontSee('verifikasiLaporan(', false)
            ->call('terimaLaporan', $notifPpa->id_notif)
            ->call('terimaLaporan', $notifSalahScope->id_notif)
            ->call('verifikasiLaporan', $notifSalahScope->id_notif);

        $this->assertSame('diterima', $laporanPpa->fresh()->status);
        $this->assertSame('dibaca', $notifPpa->fresh()->status);
        $this->assertTrue(
            Notifikasi::where('id_akun', $pelapor->id_akun)
                ->where('tipe', 'user')
                ->where('judul', "{$laporanPpa->id_laporan} - Laporan Diterima")
                ->exists()
        );

        // Laporan Dinsos di luar scope PPA tidak boleh berubah status
        $this->assertSame('dikirim', $laporanDinsos->fresh()->status);
    }

    public function test_detail_notifikasi_menyediakan_shortcut_tandai_dibaca_eksplisit_dan_terisolasi_per_akun(): void
    {
        $dinsos = $this->makeUser('admin_dinsos');
        $ppa = $this->makeUser('admin_ppa');
        $pelapor = $this->makeUser('user');

        $laporanDinsos = $this->buatLaporan($pelapor, 'Lainnya', 'permasalahan_sosial', 'dikirim');
        $notifDinsos = Notifikasi::where('id_akun', $dinsos->id_akun)
            ->where('tipe', 'admin')
            ->where('judul', 'like', $laporanDinsos->id_laporan . '%')
            ->firstOrFail();

        // Membuka detail tidak diam-diam mengubah status baca; tersedia tombol Tandai Dibaca & Verifikasi Laporan
        $component = Livewire::actingAs($dinsos)
            ->test(NotifikasiBell::class)
            ->call('lihatDetail', $notifDinsos->id_notif)
            ->assertSet('detailId', $notifDinsos->id_notif)
            ->assertSee('Detail Notifikasi')
            ->assertSee('Belum Dibaca')
            ->assertSee('Tandai Dibaca')
            ->assertSee('Verifikasi Laporan')
            ->assertSee($laporanDinsos->id_laporan)
            ->assertSee('Permasalahan Sosial')
            ->assertSee(route('dinsos.laporan.show', $laporanDinsos->id_laporan), false);

        $this->assertSame('terkirim', $notifDinsos->fresh()->status);

        // Klik Tandai Dibaca -> berubah dibaca & tombol berganti menjadi Tandai Belum Dibaca
        $component->call('tandaiDibaca', $notifDinsos->id_notif)
            ->assertSee('Sudah Dibaca')
            ->assertSee('Tandai Belum Dibaca');
        $this->assertSame('dibaca', $notifDinsos->fresh()->status);

        // Klik Tandai Belum Dibaca -> kembali terkirim
        $component->call('tandaiBelumDibaca', $notifDinsos->id_notif)
            ->assertSee('Belum Dibaca');
        $this->assertSame('terkirim', $notifDinsos->fresh()->status);

        // Admin PPA mencoba membuka detail notifikasi milik Admin Dinsos -> ditolak / tidak bocor
        Livewire::actingAs($ppa)
            ->test(NotifikasiBell::class)
            ->call('lihatDetail', $notifDinsos->id_notif)
            ->assertSet('detailId', null)
            ->assertDontSee($laporanDinsos->id_laporan);
    }

    public function test_tab_semua_dan_tandai_semua_dibaca_berfungsi_pada_modal_daftar(): void
    {
        $dinsos = $this->makeUser('admin_dinsos');
        $pelapor = $this->makeUser('user');

        $laporan1 = $this->buatLaporan($pelapor, 'Penelantaran', 'rehabilitasi_sosial', 'dikirim');
        $laporan2 = $this->buatLaporan($pelapor, 'Lainnya', 'pengaduan_bencana', 'dikirim');

        $component = Livewire::actingAs($dinsos)
            ->test(NotifikasiBell::class)
            ->call('openAll')
            ->assertSet('showAll', true)
            ->assertSet('filter', 'unread')
            ->assertSee($laporan1->id_laporan)
            ->assertSee($laporan2->id_laporan)
            ->call('tandaiSemuaDibaca')
            ->assertSee('Tidak ada notifikasi yang belum dibaca.');

        // Pindah ke tab "Semua" -> riwayat yang sudah dibaca tetap tampil
        $component->call('setFilter', 'all')
            ->assertSet('filter', 'all')
            ->assertSee($laporan1->id_laporan)
            ->assertSee($laporan2->id_laporan);
    }
}
