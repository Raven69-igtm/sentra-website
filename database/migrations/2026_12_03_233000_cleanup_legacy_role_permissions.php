<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Bersihkan izin sisa/duplikat lintas instansi pada tabel pivot role_permission
     * untuk admin_ppa (5 izin PPA) dan admin_dinsos (7 izin Dinsos) tanpa menghapus
     * master permissions atau menyentuh role superadmin.
     */
    public function up(): void
    {
        $roleAllowedMap = [
            'admin_ppa' => [
                'laporan.view_ppa',
                'laporan.process_ppa',
                'laporan.rujuk_dinsos',
                'chat.manage',
                'rekapan.export',
            ],
            'admin_dinsos' => [
                'dinsos.dashboard.view',
                'laporan.view_dinsos',
                'laporan.process_dinsos',
                'dinsos.laporan.verify',
                'dinsos.laporan.finish',
                'dinsos.laporan.reject',
                'rekapan.export',
            ],
        ];

        foreach ($roleAllowedMap as $roleName => $allowedPermNames) {
            $roleId = DB::table('roles')->where('name', $roleName)->value('id');
            if (! $roleId) {
                continue;
            }

            $allowedIds = DB::table('permissions')
                ->whereIn('name', $allowedPermNames)
                ->pluck('id')
                ->all();

            if ($allowedIds === []) {
                continue;
            }

            // Hapus hanya izin yang berada di luar daftar relevan untuk role ini.
            DB::table('role_has_permissions')
                ->where('role_id', $roleId)
                ->whereNotIn('permission_id', $allowedIds)
                ->delete();
        }
    }

    public function down(): void
    {
        // Pembersihan data duplikat/salah alamat tidak perlu dikembalikan.
    }
};
