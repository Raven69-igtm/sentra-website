<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SuperadminRoleController extends Controller
{
    private const MOBILE_ONLY_ROLES = [
        'user',
        'guest',
        'Pelapor Cepat',
    ];

    /**
     * Daftar izin operasional yang benar-benar berlaku per peran (Opsi A):
     * mencegah izin duplikat/tumpang tindih atau modul lintas instansi
     * membingungkan Superadmin saat mengatur matriks hak akses.
     */
    private const PPA_PERMISSIONS = [
        'laporan.view_ppa',
        'laporan.process_ppa',
        'laporan.rujuk_dinsos',
        'chat.manage',
        'rekapan.export',
    ];

    private const DINSOS_PERMISSIONS = [
        'dinsos.dashboard.view',
        'laporan.view_dinsos',
        'laporan.process_dinsos',
        'dinsos.laporan.verify',
        'dinsos.laporan.finish',
        'dinsos.laporan.reject',
        'rekapan.export',
    ];

    private function abortMobileOnlyRole(Role $role): void
    {
        if (in_array($role->name, self::MOBILE_ONLY_ROLES, true)) {
            abort(403, 'Role aplikasi mobile tidak dapat diatur dari panel Superadmin.');
        }
    }

    /**
     * Ambil daftar Permission relevan untuk peran tertentu.
     */
    private function permissionsForRole(?string $roleName)
    {
        $query = Permission::query()->orderBy('group')->orderBy('id');

        if ($roleName === 'superadmin') {
            return $query->get();
        }

        if (in_array($roleName, ['admin_ppa', 'admin'], true)) {
            return $query->whereIn('name', self::PPA_PERMISSIONS)->get();
        }

        if ($roleName === 'admin_dinsos') {
            return $query->whereIn('name', self::DINSOS_PERMISSIONS)->get();
        }

        // Role kustom: tampilkan seluruh modul operasional PPA & Dinsos (tanpa izin duplikat/superadmin-only)
        $operational = array_values(array_unique(array_merge(self::PPA_PERMISSIONS, self::DINSOS_PERMISSIONS)));

        return $query->whereIn('name', $operational)->get();
    }

    public function index()
    {
        $roles = Role::with('permissions:id,name')->withCount('users')->get();

        foreach ($roles as $role) {
            if (in_array($role->name, self::MOBILE_ONLY_ROLES, true)) {
                $role->active_permissions_count = 0;
                $role->available_permissions_count = 0;
                continue;
            }

            $allowedIds = $this->permissionsForRole($role->name)->pluck('id')->all();
            $ownedIds = $role->permissions->pluck('id')->all();

            $role->available_permissions_count = count($allowedIds);
            $role->active_permissions_count = count(array_intersect($ownedIds, $allowedIds));
        }

        $permissions = Permission::all()->groupBy('group');

        return view('backend.superadmin.role.index', compact('roles', 'permissions'));
    }

    public function create()
    {
        $permissions = $this->permissionsForRole(null)->groupBy('group');

        return view('backend.superadmin.role.create', compact('permissions'));
    }

    public function store(Request $request)
    {
        // Normalisasi slug SEBELUM validasi agar aturan unique memeriksa
        // nilai final yang benar-benar akan disimpan.
        $request->merge([
            'name' => Str::slug((string) $request->input('name'), '_'),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:50|regex:/^[a-z0-9_]+$/|unique:roles,name',
            'display_name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        if (in_array($validated['name'], self::MOBILE_ONLY_ROLES, true)) {
            return back()->withInput()->with('error', 'Role aplikasi mobile tidak dapat dibuat atau diatur melalui panel Superadmin.');
        }

        $role = Role::create([
            'name' => $validated['name'],
            'display_name' => $validated['display_name'],
            'description' => $validated['description'] ?? null,
            'is_system' => false,
        ]);

        $allowedIds = $this->permissionsForRole($role->name)->pluck('id')->all();
        $selectedIds = array_values(array_intersect(
            array_map('intval', $validated['permissions'] ?? []),
            $allowedIds
        ));

        if ($selectedIds !== []) {
            $role->permissions()->sync($selectedIds);
        }

        ActivityLog::record('data', "Membuat role '{$role->display_name}' ({$role->name}) dengan " . count($selectedIds) . ' hak akses.', 'role', "role-{$role->id}");

        return redirect()->route('superadmin.roles.index')
            ->with('success', "Role '{$role->display_name}' berhasil dibuat.");
    }

    public function edit($id)
    {
        $role = Role::with('permissions')->withCount('users')->findOrFail($id);
        $this->abortMobileOnlyRole($role);

        $rolePermissions = $this->permissionsForRole($role->name);
        $allowedIds = $rolePermissions->pluck('id')->all();
        $permissions = $rolePermissions->groupBy('group');
        $assignedPermissionIds = array_values(array_intersect(
            $role->permissions->pluck('id')->map(fn ($v) => (int) $v)->all(),
            $allowedIds
        ));

        return view('backend.superadmin.role.edit', compact('role', 'permissions', 'assignedPermissionIds'));
    }

    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);
        $this->abortMobileOnlyRole($role);

        $validated = $request->validate([
            'display_name' => 'required|string|max:100',
            'description' => 'nullable|string|max:255',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role->display_name = $validated['display_name'];
        $role->description = $validated['description'] ?? null;
        $role->save();

        // Superadmin bersifat wildcard penuh — izinnya dijaga tetap utuh agar tidak self-lockout.
        if ($role->name !== 'superadmin') {
            $allowedIds = $this->permissionsForRole($role->name)->pluck('id')->all();
            $selectedIds = array_values(array_intersect(
                array_map('intval', $validated['permissions'] ?? []),
                $allowedIds
            ));
            $role->permissions()->sync($selectedIds);
        }

        ActivityLog::record('data', "Memperbarui role '{$role->display_name}' ({$role->name}) beserta hak aksesnya.", 'role', "role-{$role->id}");

        return redirect()->route('superadmin.roles.index')
            ->with('success', "Role '{$role->display_name}' dan hak akses berhasil diperbarui.");
    }

    public function destroy($id)
    {
        $role = Role::withCount('users')->findOrFail($id);
        $this->abortMobileOnlyRole($role);

        if ($role->is_system) {
            return back()->with('error', 'Role sistem bawaan tidak dapat dihapus.');
        }

        if ($role->users_count > 0) {
            return back()->with('error', "Role tidak dapat dihapus karena masih digunakan oleh {$role->users_count} pengguna.");
        }

        $roleName = $role->display_name;
        $role->permissions()->detach();
        $role->delete();

        ActivityLog::record('data', "Menghapus role '{$roleName}'.", 'role', "role-{$id}");

        return redirect()->route('superadmin.roles.index')
            ->with('success', 'Role berhasil dihapus.');
    }
}
