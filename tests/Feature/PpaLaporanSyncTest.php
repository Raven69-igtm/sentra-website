<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\UserMobile;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PpaLaporanSyncTest extends TestCase
{
    use DatabaseTransactions;

    private function buatAdminPpa(): Akun
    {
        return Akun::create([
            'notelp' => '0811' . random_int(10000000, 99999999),
            'nama' => 'Admin PPA Uji',
            'email' => 'admin.ppa.' . uniqid() . '@contoh.test',
            'password' => Hash::make('rahasia123'),
            'role' => 'admin_ppa',
            'is_active' => true,
        ]);
    }

    private function buatUserMobile(): UserMobile
    {
        return UserMobile::create([
            'notelp' => '0812' . random_int(10000000, 99999999),
            'nama' => 'Pelapor PPA Uji',
            'email' => 'pelapor.ppa.' . uniqid() . '@contoh.test',
            'password' => Hash::make('rahasia123'),
            'role' => 'user',
            'is_active' => true,
        ]);
    }

    public function test_siklus_penuh_laporan_mobile_ke_web_admin_ppa_sinkron_dan_kirim_notifikasi(): void
    {
        $user = $this->buatUserMobile();
        $admin = $this->buatAdminPpa();

        // 1. Mobile mengirim laporan PPA lengkap (status dikirim, penerima berbeda tanpa NIK,
        //    telp 10 digit, agama 'Lainnya', jenis_kelamin 'Perempuan', anak parsial hanya Nama).
        Sanctum::actingAs($user, ['mobile']);
        $postResp = $this->postJson('/api/post-report', [
            'id_akun' => $user->id_akun,
            'kategori' => 'unset',
            'status' => 'dikirim',
            'detail_pelapor' => [
                'nik' => '3518000000001234',
                'nama' => 'Budi Pelapor',
                'alamat' => 'Jl. Melati No. 1',
                'hubungan_dengan_korban' => 'Orang tua',
                'no_telp' => '0812345678', // 10 digit
            ],
            'detail_penerima_manfaat' => [
                'nik' => null,
                'nama' => 'Siti Korban',
                'Tempat_lahir' => 'Nganjuk',
                'tanggal_lahir' => null,
                'umur' => null,
                'jenis_kelamin' => 'Perempuan',
                'pekerjaan' => 'Pelajar',
                'agama' => 'Lainnya',
                'alamat' => 'Jl. Melati No. 1',
                'pendidikan' => 'SMA',
                'hubungan_dengan_terlapor' => 'Tetangga',
                'notelp' => '0819876543', // 10 digit
                'informasi_tambahan' => null,
            ],
            'detail_terlapor' => [
                'nik' => null,
                'nama' => 'Andi Terlapor',
                'umur' => '35',
                'alamat' => 'Desa Sebelah',
                'jenis_kelamin' => 'Laki-laki',
                'hubungan_dengan_korban' => 'Tetangga',
                'informasi_tambahan' => null,
            ],
            'detail_kasus' => [
                'tanggal' => '2026-11-23',
                'waktu_kejadian' => '2026-11-23T14:30:00.000',
                'tempat_kejadian' => 'Desa Sukorejo, Nganjuk',
                'kronologi' => 'Kronologi uji sinkronisasi PPA mobile ke web admin.',
            ],
            'informasi_anak' => [
                [
                    'nama' => 'Citra Anak Parsial',
                    'tanggal_lahir' => null,
                    'umur' => null,
                    'jenis_kelamin' => null,
                    'pendidikan' => null,
                    'agama' => null,
                    'status' => null,
                ],
            ],
        ])->assertStatus(200)->assertJsonPath('success', true);

        $idLaporan = $postResp->json('data.laporan.id_laporan');
        $this->assertNotEmpty($idLaporan);
        // Pastikan notelp penerima manfaat terdekripsi (bukan ciphertext)
        $this->assertSame('0819876543', $postResp->json('data.detail_penerima.notelp'));

        // 2. Web Admin PPA melihat laporan berstatus 'dikirim' di /laporan dan /laporan/{id}/edit
        $this->actingAs($admin);
        $this->get('/laporan?status=dikirim')
            ->assertOk()
            ->assertSee($idLaporan)
            ->assertSee('Terima');

        $this->get("/laporan/{$idLaporan}/edit")
            ->assertOk()
            ->assertSee('0819876543') // notelp terdekripsi
            ->assertSee('Citra Anak Parsial')
            ->assertSee('value="Perempuan"', false)
            ->assertSee('value="Lainnya"', false);

        // 3. Admin PPA klik Terima (dikirim -> diterima) -> Notifikasi user tercipta
        $this->putJson("/laporan/{$idLaporan}/terima", [], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('status', 'diterima');

        $this->assertDatabaseHas('laporan', [
            'id_laporan' => $idLaporan,
            'status' => 'diterima',
        ]);
        $this->assertTrue(
            Notifikasi::where('id_akun', $user->id_akun)
                ->where('tipe', 'user')
                ->where('judul', "{$idLaporan} - Laporan Diterima")
                ->exists()
        );

        // 4. Admin PPA menolak kategori Dinsos ('Penelantaran') pada update PPA
        $this->put("/laporan/{$idLaporan}", [
            'kategori' => 'Penelantaran',
            'pelapor' => [
                'nik' => '3518000000001234',
                'nama' => 'Budi Pelapor',
                'alamat' => 'Jl. Melati No. 1',
                'hubungan' => 'Orang tua',
                'telepon' => '0812345678',
            ],
            'kasus' => [
                'tanggal' => '2026-11-23',
                'waktu' => '14:30',
                'tempat' => 'Desa Sukorejo, Nganjuk',
                'kronologi' => 'Kronologi uji',
            ],
        ])->assertSessionHasErrors('kategori');

        // 5. Admin PPA proses & simpan edit dengan anak parsial -> status diproses, anak TIDAK terhapus
        $laporanModel = Laporan::with('detail_penerima_manfaat.informasi_anak')->findOrFail($idLaporan);
        $idAnak = $laporanModel->detail_penerima_manfaat->informasi_anak->first()->id_anak;

        $this->put("/laporan/{$idLaporan}", [
            'anak_sync' => '1',
            'kategori' => 'Kekerasan Psikis',
            'pelapor' => [
                'nik' => '3518000000001234',
                'nama' => 'Budi Pelapor',
                'alamat' => 'Jl. Melati No. 1',
                'hubungan' => 'Orang tua',
                'telepon' => '0812345678',
            ],
            'penerima' => [
                'nik' => '',
                'nama' => 'Siti Korban',
                'ttl' => 'Nganjuk',
                'tanggal' => '',
                'umur' => '',
                'jk' => 'Perempuan',
                'pekerjaan' => 'Pelajar',
                'agama' => 'Lainnya',
                'pendidikan' => 'SMA',
                'alamat' => 'Jl. Melati No. 1',
                'hubungan_terlapor' => 'Tetangga',
                'telepon' => '0819876543',
                'informasi_tambahan' => '',
            ],
            'terlapor' => [
                'nik' => '',
                'nama' => 'Andi Terlapor',
                'umur' => '35',
                'alamat' => 'Desa Sebelah',
                'jk' => 'Laki-laki',
                'hubungan' => 'Tetangga',
                'informasi_tambahan' => '',
            ],
            'anak' => [
                [
                    'id' => $idAnak,
                    'nama' => 'Citra Anak Parsial',
                    'tanggal' => '',
                    'umur' => '',
                    'jenis_kelamin' => '',
                    'pendidikan' => '',
                    'agama' => '',
                    'status' => '',
                ],
            ],
            'kasus' => [
                'tanggal' => '2026-11-23',
                'waktu' => '14:30',
                'tempat' => 'Desa Sukorejo, Nganjuk',
                'kronologi' => 'Kronologi uji sinkronisasi PPA mobile ke web admin.',
            ],
        ])->assertRedirect(route('laporan_proses'));

        $laporanModel->refresh()->load('detail_penerima_manfaat.informasi_anak');
        $this->assertSame('diproses', $laporanModel->status);
        $this->assertSame('Kekerasan Psikis', $laporanModel->kategori);
        $this->assertCount(1, $laporanModel->detail_penerima_manfaat->informasi_anak);
        $this->assertSame('Citra Anak Parsial', $laporanModel->detail_penerima_manfaat->informasi_anak->first()->nama);
        $this->assertTrue(
            Notifikasi::where('id_akun', $user->id_akun)
                ->where('tipe', 'user')
                ->where('judul', "{$idLaporan} - Laporan Dalam Proses")
                ->exists()
        );

        // 6. Admin PPA klik Rujuk (diproses -> dirujuk) dengan Modal Form Rujukan (Opsi 1)
        //    serta validasi wajib isi instansi_tujuan & jenis_layanan.
        $this->putJson("/laporan/{$idLaporan}/rujuk", [], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['instansi_tujuan', 'jenis_layanan']);

        $this->putJson("/laporan/{$idLaporan}/rujuk", [
            'instansi_tujuan' => 'RSUD / Puskesmas (Layanan Medis & Visum)',
            'jenis_layanan' => 'Layanan Medis & Visum',
            'nomor_surat' => '463/01/PPA/2026',
            'catatan_petugas' => 'Catatan internal rahasia petugas PPA.',
            'pesan_pelapor' => 'Silakan membawa kartu identitas saat pendampingan visum.',
        ], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('rujukan_count', 1);

        $this->assertDatabaseHas('laporan', [
            'id_laporan' => $idLaporan,
            'status' => 'dirujuk',
        ]);
        $this->assertDatabaseHas('rujukan_laporan', [
            'id_laporan' => $idLaporan,
            'instansi_tujuan' => 'RSUD / Puskesmas (Layanan Medis & Visum)',
            'jenis_layanan' => 'Layanan Medis & Visum',
            'nomor_surat' => '463/01/PPA/2026',
        ]);

        // Notifikasi mobile memuat instansi tujuan & pesan pelapor, tanpa catatan internal petugas
        $notifRujukan = Notifikasi::where('id_akun', $user->id_akun)
            ->where('tipe', 'user')
            ->where('judul', "{$idLaporan} - Laporan Dirujuk")
            ->latest('id_notif')
            ->first();
        $this->assertNotNull($notifRujukan);
        $this->assertStringContainsString('RSUD / Puskesmas (Layanan Medis & Visum)', $notifRujukan->pesan);
        $this->assertStringContainsString('pendampingan visum', $notifRujukan->pesan);
        $this->assertStringNotContainsString('Catatan internal rahasia', $notifRujukan->pesan);

        // 6b. Multi-rujukan paralel saat status sudah dirujuk (Instansi Lainnya)
        $this->putJson("/laporan/{$idLaporan}/rujuk", [
            'instansi_tujuan' => 'Instansi Lainnya',
            'instansi_lainnya' => 'Kejaksaan Negeri Nganjuk',
            'jenis_layanan' => 'Pendampingan Hukum / Pidana',
            'pesan_pelapor' => 'Berkas pendampingan hukum telah diteruskan.',
        ], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('rujukan_count', 2);

        // API Mobile trackReport mengembalikan riwayat rujukan tanpa catatan_petugas internal
        $trackResp = $this->postJson('/api/track-report', ['id_laporan' => $idLaporan])
            ->assertOk();
        $rujukanMobile = $trackResp->json('laporan.rujukan');
        $this->assertCount(2, $rujukanMobile);
        $this->assertArrayNotHasKey('catatan_petugas', $rujukanMobile[0]);

        // Laporan dirujuk tetap tampil di daftar aktif /laporan & belum masuk koleksi /laporan_selesai
        $this->get('/laporan?status=dirujuk')
            ->assertOk()
            ->assertViewHas('laporan', fn ($items) => $items->contains('id_laporan', $idLaporan))
            ->assertSee($idLaporan);
        $this->get('/laporan_selesai')
            ->assertOk()
            ->assertViewHas('laporan', fn ($items) => ! $items->contains('id_laporan', $idLaporan));

        // 7. Admin PPA menyelesaikan laporan yang sudah dirujuk (dirujuk -> selesai) -> pindah ke /laporan_selesai + notif
        $this->putJson("/laporan/{$idLaporan}/selesai", [], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('laporan', [
            'id_laporan' => $idLaporan,
            'status' => 'selesai',
        ]);
        $this->assertTrue(
            Notifikasi::where('id_akun', $user->id_akun)
                ->where('tipe', 'user')
                ->where('judul', "{$idLaporan} - Laporan Selesai")
                ->exists()
        );
        $this->get('/laporan')
            ->assertOk()
            ->assertViewHas('laporan', fn ($items) => ! $items->contains('id_laporan', $idLaporan));
        $this->get('/laporan_selesai')
            ->assertOk()
            ->assertViewHas('laporan', fn ($items) => $items->contains('id_laporan', $idLaporan))
            ->assertSee($idLaporan);

        // Jejak riwayat rujukan tetap tampil permanen di preview meski laporan sudah selesai
        $this->get("/laporan/preview/{$idLaporan}")
            ->assertOk()
            ->assertSee('RIWAYAT RUJUKAN (2)')
            ->assertSee('RSUD / Puskesmas (Layanan Medis & Visum)')
            ->assertSee('Kejaksaan Negeri Nganjuk');
    }

    public function test_laporan_cepat_anonim_bisa_diterima_tanpa_kirim_notifikasi_ke_guest(): void
    {
        $admin = $this->buatAdminPpa();

        $resp = $this->postJson('/api/laporan-cepat', [
            'nik' => '3518000000009999',
            'nama' => 'Pelapor Cepat Anonim',
            'no_telp' => '0812345678',
            'alamat' => 'Jl. Sudirman Nganjuk',
            'deskripsi' => 'Laporan cepat darurat tanpa login untuk uji tindak lanjut admin PPA.',
        ])->assertStatus(201)->assertJsonPath('success', true);

        $idLaporan = $resp->json('data.id_laporan');
        $laporan = Laporan::with('akun')->findOrFail($idLaporan);
        $this->assertTrue($laporan->isAnonim());

        $this->actingAs($admin);

        // Detail laporan cepat menampilkan label anonim & tombol Terima
        $this->get("/laporan-cepat/{$idLaporan}")
            ->assertOk()
            ->assertSee('Pelapor Anonim')
            ->assertSee('Terima Laporan');

        $notifBefore = Notifikasi::where('id_akun', $laporan->id_akun)->where('tipe', 'user')->count();

        $this->put("/laporan/{$idLaporan}/terima")->assertRedirect();

        $this->assertDatabaseHas('laporan', [
            'id_laporan' => $idLaporan,
            'status' => 'diterima',
        ]);

        // Akun guest anonim tidak menerima notifikasi user
        $notifAfter = Notifikasi::where('id_akun', $laporan->id_akun)->where('tipe', 'user')->count();
        $this->assertSame($notifBefore, $notifAfter);
    }

    public function test_riwayat_dan_pencarian_mobile_memisahkan_scope_ppa_dan_pjsrk(): void
    {
        $user = $this->buatUserMobile();
        Sanctum::actingAs($user, ['mobile']);

        // 1. Buat 1 laporan PPA (layanan_pjsrk = null)
        $ppaResp = $this->postJson('/api/post-report', [
            'id_akun' => $user->id_akun,
            'kategori' => 'Kekerasan Fisik',
            'status' => 'dikirim',
            'detail_pelapor' => [
                'nik' => '3518000000001111',
                'nama' => 'Pelapor Scope PPA',
                'alamat' => 'Jl. Mawar No. 2',
                'hubungan_dengan_korban' => 'Orang tua',
                'no_telp' => '0812345678',
            ],
            'detail_penerima_manfaat' => [
                'nama' => 'Korban Scope PPA',
                'Tempat_lahir' => 'Nganjuk',
                'jenis_kelamin' => 'Perempuan',
            ],
            'detail_kasus' => [
                'tanggal' => '2026-11-23',
                'waktu_kejadian' => '10:00:00',
                'tempat_kejadian' => 'Kecamatan Nganjuk',
                'kronologi' => 'Uji pemisahan riwayat PPA.',
            ],
        ])->assertStatus(200);
        $idPpa = $ppaResp->json('data.laporan.id_laporan');

        // 2. Buat 1 laporan PJSRK (layanan_pjsrk = rehabilitasi_sosial)
        $pjsrkResp = $this->postJson('/api/pjsrk/cepat', [
            'id_akun' => $user->id_akun,
            'layanan' => 'rehabilitasi_sosial',
            'nama' => 'Pelapor Scope PJSRK',
            'telepon' => '081234567890',
            'lokasi' => 'Desa Bagor, Nganjuk',
            'jenis' => 'Tunawisma',
            'deskripsi' => 'Uji pemisahan riwayat PJSRK agar tidak masuk ke PPA.',
        ])->assertStatus(201);
        $idPjsrk = $pjsrkResp->json('data.id_laporan');
        $statusPjsrk = Laporan::where('id_laporan', $idPjsrk)->value('status');

        // 3. GET /api/user-reports/{id}?scope=ppa hanya kembalikan laporan PPA
        $ppaList = collect(
            $this->getJson("/api/user-reports/{$user->id_akun}?scope=ppa")
                ->assertOk()
                ->json('laporan')
        )->pluck('id_laporan')->all();
        $this->assertContains($idPpa, $ppaList);
        $this->assertNotContains($idPjsrk, $ppaList);

        // 4. GET /api/user-reports/{id}?scope=pjsrk hanya kembalikan laporan PJSRK
        $pjsrkList = collect(
            $this->getJson("/api/user-reports/{$user->id_akun}?scope=pjsrk")
                ->assertOk()
                ->json('laporan')
        )->pluck('id_laporan')->all();
        $this->assertContains($idPjsrk, $pjsrkList);
        $this->assertNotContains($idPpa, $pjsrkList);

        // 5. GET /api/user-reports-by-category/{id}/{status}?scope=ppa|pjsrk
        $ppaByStatus = collect(
            $this->getJson("/api/user-reports-by-category/{$user->id_akun}/dikirim?scope=ppa")
                ->assertOk()
                ->json('laporan')
        )->pluck('id_laporan')->all();
        $this->assertContains($idPpa, $ppaByStatus);
        $this->assertNotContains($idPjsrk, $ppaByStatus);

        $pjsrkByStatus = collect(
            $this->getJson("/api/user-reports-by-category/{$user->id_akun}/{$statusPjsrk}?scope=pjsrk")
                ->assertOk()
                ->json('laporan')
        )->pluck('id_laporan')->all();
        $this->assertContains($idPjsrk, $pjsrkByStatus);
        $this->assertNotContains($idPpa, $pjsrkByStatus);

        // 6. GET /api/search dengan ?scope=ppa tidak mengembalikan ID laporan PJSRK
        $searchPpa = collect(
            $this->getJson("/api/search?keyword={$idPjsrk}&id_akun={$user->id_akun}&scope=ppa")
                ->assertOk()
                ->json()
        )->pluck('id_laporan')->all();
        $this->assertNotContains($idPjsrk, $searchPpa);

        $searchPjsrk = collect(
            $this->getJson("/api/search?keyword={$idPjsrk}&id_akun={$user->id_akun}&scope=pjsrk")
                ->assertOk()
                ->json()
        )->pluck('id_laporan')->all();
        $this->assertContains($idPjsrk, $searchPjsrk);

        // 7. Tanpa ?scope tetap backward-compatible (mengembalikan keduanya)
        $allList = collect(
            $this->getJson("/api/user-reports/{$user->id_akun}")
                ->assertOk()
                ->json('laporan')
        )->pluck('id_laporan')->all();
        $this->assertContains($idPpa, $allList);
        $this->assertContains($idPjsrk, $allList);
    }

    public function test_track_report_mengisolasi_scope_pjsrk_ppa_melindungi_pii_publik_dan_pesan_404_indonesia(): void
    {
        $pemilik = UserMobile::create([
            'notelp' => '0819' . random_int(10000000, 99999999),
            'nama' => 'Pelapor Track Uji',
            'email' => 'track.' . uniqid() . '@contoh.test',
            'password' => Hash::make('rahasia123'),
            'role' => 'user',
            'is_active' => true,
        ]);

        $tokenPemilik = $pemilik->createToken('mobile', ['mobile'])->plainTextToken;

        // Buat 1 laporan PPA & 1 laporan PJSRK milik akun ini
        $idPpa = $this->withToken($tokenPemilik)->postJson('/api/post-report', [
            'kategori' => 'Kekerasan Fisik',
            'status' => 'dikirim',
            'detail_pelapor' => [
                'nik' => '3518000000002222',
                'nama' => 'Pelapor Rahasia PPA',
                'alamat' => 'Jl. Rahasia 1',
                'hubungan_dengan_korban' => 'Orang tua',
                'no_telp' => '081234567890',
            ],
            'detail_penerima_manfaat' => [
                'nama' => 'Korban Rahasia PPA',
                'Tempat_lahir' => 'Nganjuk',
                'tanggal_lahir' => '2012-01-01',
                'umur' => 14,
                'jenis_kelamin' => 'Perempuan',
                'pekerjaan' => 'Pelajar',
                'agama' => 'Islam',
                'pendidikan' => 'SMP',
                'alamat' => 'Jl. Rahasia 1',
                'hubungan_dengan_terlapor' => 'Tetangga',
                'notelp' => '081234567891',
            ],
            'detail_kasus' => [
                'tanggal' => '2026-11-27',
                'waktu_kejadian' => '09:00',
                'tempat_kejadian' => 'Nganjuk',
                'kronologi' => 'Kronologi rahasia PPA.',
            ],
        ])->assertOk()->json('data.laporan.id_laporan');
        $this->assertNotEmpty($idPpa);

        $idPjsrk = $this->withToken($tokenPemilik)->postJson('/api/pjsrk/cepat', [
            'layanan' => 'pengaduan_bencana',
            'nama' => 'Pelapor Bencana Uji',
            'telepon' => '081234567892',
            'lokasi' => 'Kecamatan Kertosono',
            'jenis' => 'Banjir',
            'deskripsi' => 'Banjir merendam jalan utama.',
        ])->assertStatus(201)->json('data.id_laporan');

        // 1. Lacak publik (tanpa login) dengan scope=pjsrk: hanya kembalikan ringkasan aman, laporan = null (tanpa PII)
        $this->flushHeaders();
        auth()->forgetGuards();
        $this->postJson('/api/track-report', [
            'id_laporan' => strtolower($idPjsrk),
            'scope' => 'pjsrk',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('is_owner', false)
            ->assertJsonPath('ringkasan.id_laporan', $idPjsrk)
            ->assertJsonPath('ringkasan.layanan_pjsrk', 'pengaduan_bencana')
            ->assertJsonPath('ringkasan.layanan_label', 'Pengaduan Bencana')
            ->assertJsonPath('laporan', null);

        // 2. Isolasi privasi: ID PPA TIDAK BOLEH terlacak dari scope=pjsrk, dan ID PJSRK TIDAK BOLEH dari scope=ppa
        $this->postJson('/api/track-report', [
            'id_laporan' => $idPpa,
            'scope' => 'pjsrk',
        ])->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonFragment(['message' => 'Laporan PJSRK dengan ID tersebut tidak ditemukan. Periksa kembali nomor tiket Anda.']);

        $this->postJson('/api/track-report', [
            'id_laporan' => $idPjsrk,
            'scope' => 'ppa',
        ])->assertStatus(404)
            ->assertJsonPath('success', false)
            ->assertJsonFragment(['message' => 'Laporan PPA dengan ID tersebut tidak ditemukan. Periksa kembali nomor tiket Anda.']);

        // 3. ID acak/tidak ada mengembalikan 404 pesan Indonesia (bukan 422 Inggris)
        $this->postJson('/api/track-report', [
            'id_laporan' => 'RKN-TIDAK-ADA-999',
            'scope' => 'pjsrk',
        ])->assertStatus(404)
            ->assertJsonFragment(['message' => 'Laporan PJSRK dengan ID tersebut tidak ditemukan. Periksa kembali nomor tiket Anda.']);

        // 4. Pemilik laporan yang login (Bearer token) tetap memperoleh is_owner=true dan objek laporan lengkap
        $this->withToken($tokenPemilik)->postJson('/api/track-report', [
            'id_laporan' => $idPjsrk,
            'scope' => 'pjsrk',
        ])->assertOk()
            ->assertJsonPath('is_owner', true)
            ->assertJsonPath('laporan.id_laporan', $idPjsrk);
    }
}
