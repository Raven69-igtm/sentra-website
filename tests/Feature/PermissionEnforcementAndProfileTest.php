<?php

namespace Tests\Feature;

use App\Models\Akun;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class PermissionEnforcementAndProfileTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array<int, string> */
    private array $createdAvatarPaths = [];

    protected function tearDown(): void
    {
        foreach ($this->createdAvatarPaths as $path) {
            if (is_file($path)) {
                @unlink($path);
            }
        }
        $this->createdAvatarPaths = [];

        parent::tearDown();
    }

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

    /**
     * PNG 1x1 valid dalam biner (tanpa memerlukan ekstensi ext-gd).
     */
    private function fakeValidPng(string $name = 'foto.png'): UploadedFile
    {
        $pngBytes = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2dIAAAAASUVORK5CYII='
        );

        return UploadedFile::fake()->createWithContent($name, $pngBytes);
    }

    public function test_matriks_hak_akses_hanya_menampilkan_modul_relevan_per_peran_dan_ada_peringatan(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $ppaRole = Role::where('name', 'admin_ppa')->firstOrFail();
        $dinsosRole = Role::where('name', 'admin_dinsos')->firstOrFail();

        $this->actingAs($superadmin)
            ->get(route('superadmin.roles.index'))
            ->assertOk()
            ->assertSee('5 / 5 Izin')
            ->assertSee('7 / 7 Izin')
            ->assertDontSee('13 Izin')
            ->assertDontSee('10 Izin');

        $this->actingAs($superadmin)
            ->get(route('superadmin.roles.edit', $ppaRole->id))
            ->assertOk()
            ->assertSee('Laporan PPA')
            ->assertSee('Melihat Laporan Kasus PPA')
            ->assertSee('Chat Konsultasi')
            ->assertSee('Rekapan')
            ->assertSee('data-perm-toggle-group', false)
            ->assertSee('Peringatan Perubahan Hak Akses', false)
            ->assertDontSee('(laporan.view_ppa)')
            ->assertDontSee('(chat.manage)')
            ->assertDontSee('Dinsos PJSRK')
            ->assertDontSee('(setting.view)')
            ->assertDontSee('(akun.view)');

        $this->actingAs($superadmin)
            ->get(route('superadmin.roles.edit', $dinsosRole->id))
            ->assertOk()
            ->assertSee('Dinsos PJSRK')
            ->assertSee('Laporan Dinsos')
            ->assertSee('Rekapan')
            ->assertDontSee('(chat.manage)')
            ->assertDontSee('(akun.view)');
    }

    public function test_pencabutan_hak_akses_admin_ppa_langsung_memblokir_route_dan_menyembunyikan_sidebar(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $adminPpa = $this->makeUser('admin_ppa');
        $ppaRole = Role::where('name', 'admin_ppa')->firstOrFail();

        // Awal: Admin PPA memiliki izin chat & rekapan
        $this->actingAs($adminPpa)->get(route('rekapan'))->assertOk();
        $this->actingAs($adminPpa)->get(route('chat.index'))->assertOk();

        // Superadmin hanya mengizinkan laporan.view_ppa (mencabut chat.manage & rekapan.export)
        $viewPpaId = Permission::where('name', 'laporan.view_ppa')->value('id');
        $this->actingAs($superadmin)
            ->put(route('superadmin.roles.update', $ppaRole->id), [
                'display_name' => $ppaRole->display_name,
                'description' => $ppaRole->description,
                'permissions' => [$viewPpaId],
            ])
            ->assertRedirect(route('superadmin.roles.index'));

        $adminPpa->flushPermissionCache();

        // Route yang dicabut langsung ditolak 403
        $this->actingAs($adminPpa)->get(route('rekapan'))->assertForbidden();
        $this->actingAs($adminPpa)->get(route('chat.index'))->assertForbidden();

        // Sidebar menyembunyikan menu Chat & Rekapan, tetapi tetap menampilkan Laporan
        $this->actingAs($adminPpa)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('laporan_proses'), false)
            ->assertDontSee(route('rekapan'), false)
            ->assertDontSee(route('chat.index'), false);
    }

    public function test_pencabutan_hak_akses_admin_dinsos_langsung_memblokir_modul_dinsos(): void
    {
        $superadmin = $this->makeUser('superadmin');
        $adminDinsos = $this->makeUser('admin_dinsos');
        $dinsosRole = Role::where('name', 'admin_dinsos')->firstOrFail();

        // Hanya izinkan dinsos.dashboard.view (cabut laporan.view_dinsos & rekapan.export)
        $dashPermId = Permission::where('name', 'dinsos.dashboard.view')->value('id');
        $this->actingAs($superadmin)
            ->put(route('superadmin.roles.update', $dinsosRole->id), [
                'display_name' => $dinsosRole->display_name,
                'description' => $dinsosRole->description,
                'permissions' => [$dashPermId],
            ])
            ->assertRedirect(route('superadmin.roles.index'));

        $adminDinsos->flushPermissionCache();

        $this->actingAs($adminDinsos)->get(route('dinsos.laporan.index'))->assertForbidden();
        $this->actingAs($adminDinsos)->get(route('rekapan'))->assertForbidden();
        $this->actingAs($adminDinsos)
            ->get(route('dinsos.dashboard'))
            ->assertOk()
            ->assertDontSee('title="Laporan PJSRK"', false)
            ->assertDontSee('title="Laporan Cepat"', false);
    }

    public function test_profil_dan_ubah_foto_profil_berfungsi_untuk_ppa_dinsos_dan_superadmin(): void
    {
        $cases = [
            [
                'role' => 'admin_ppa',
                'edit' => 'admin.profile.edit',
                'update' => 'admin.profile.update',
                'password' => 'admin.profile.password',
                'avatarDestroy' => 'admin.profile.avatar.destroy',
            ],
            [
                'role' => 'admin_dinsos',
                'edit' => 'dinsos.profile.edit',
                'update' => 'dinsos.profile.update',
                'password' => 'dinsos.profile.password',
                'avatarDestroy' => 'dinsos.profile.avatar.destroy',
            ],
            [
                'role' => 'superadmin',
                'edit' => 'superadmin.profile.edit',
                'update' => 'superadmin.profile.update',
                'password' => 'superadmin.profile.password',
                'avatarDestroy' => 'superadmin.profile.avatar.destroy',
            ],
        ];

        foreach ($cases as $cfg) {
            $user = $this->makeUser($cfg['role']);

            // 1. Buka halaman profil
            $editResponse = $this->actingAs($user)
                ->get(route($cfg['edit']))
                ->assertOk()
                ->assertSee('Profil Saya')
                ->assertSee('Foto Profil');

            if (in_array($cfg['role'], ['admin_ppa', 'admin_dinsos'], true)) {
                $editResponse
                    ->assertSee('instansi.css', false)
                    ->assertSee('instansi-profile-banner', false)
                    ->assertSee('instansi-pw-group', false);
            }

            // 2. Perbarui data + unggah foto profil
            $newEmail = 'updated.' . $cfg['role'] . '.' . Str::random(6) . '@sentra.test';
            $this->actingAs($user)
                ->put(route($cfg['update']), [
                    'nama' => 'Nama Baru ' . $cfg['role'],
                    'email' => $newEmail,
                    'notelp' => '081399998888',
                    'avatar' => $this->fakeValidPng('avatar-' . $cfg['role'] . '.png'),
                ])
                ->assertRedirect(route($cfg['edit']))
                ->assertSessionHas('success');

            $user->refresh();
            $this->assertSame('Nama Baru ' . $cfg['role'], $user->nama);
            $this->assertSame($newEmail, $user->email);
            $this->assertNotEmpty($user->avatar);
            $this->assertStringStartsWith('uploads/avatars/', (string) $user->avatar);

            $savedPath = public_path((string) $user->avatar);
            $this->createdAvatarPaths[] = $savedPath;
            $this->assertFileExists($savedPath);

            // Foto tampil di halaman profil & navbar
            $this->actingAs($user)
                ->get(route($cfg['edit']))
                ->assertOk()
                ->assertSee((string) $user->avatar, false);

            // 3. Hapus foto profil
            $this->actingAs($user)
                ->delete(route($cfg['avatarDestroy']))
                ->assertRedirect(route($cfg['edit']))
                ->assertSessionHas('success');

            $user->refresh();
            $this->assertNull($user->avatar);
            $this->assertFileDoesNotExist($savedPath);

            // 4. Ganti password (password lama salah ditolak, benar berhasil)
            $this->actingAs($user)
                ->from(route($cfg['edit']))
                ->put(route($cfg['password']), [
                    'current_password' => 'SalahTotal123!',
                    'password' => 'SandiBaru999!',
                    'password_confirmation' => 'SandiBaru999!',
                ])
                ->assertSessionHasErrors('current_password');

            $this->actingAs($user)
                ->put(route($cfg['password']), [
                    'current_password' => 'RahasiaUji123!',
                    'password' => 'SandiBaru999!',
                    'password_confirmation' => 'SandiBaru999!',
                ])
                ->assertRedirect(route($cfg['edit']))
                ->assertSessionHas('success');

            $user->refresh();
            $this->assertTrue(Hash::check('SandiBaru999!', $user->password));
        }
    }
}
