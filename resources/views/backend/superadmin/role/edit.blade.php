@extends('backend.superadmin.layout.superadmin_layout')

@section('admin')
<div class="container-fluid px-4">
    @include('backend.superadmin.components.page-header', [
        'title' => 'Atur Hak Akses',
        'subtitle' => 'Perbarui penugasan izin modul untuk peran ' . $role->display_name . '.',
        'icon' => 'fa-sliders',
        'actionUrl' => route('superadmin.roles.index'),
        'actionLabel' => 'Kembali ke Daftar',
        'actionIcon' => 'fa-arrow-left',
        'actionClass' => 'btn-oripio-light',
    ])

    @include('backend.superadmin.components.alerts')

    @php
        $isSuperadminRole = $role->name === 'superadmin';
        $totalPermsAvailable = $permissions->flatten()->count();
        $initialIds = array_map('intval', old('permissions', $assignedPermissionIds));
    @endphp

    <div class="card p-2" data-reveal style="--d: 40ms;">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                <div class="d-flex align-items-center">
                    <div class="page-head-icon" style="width: 40px; height: 40px; flex-basis: 40px; font-size: 0.95rem;">
                        <i class="fa fa-id-badge"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0" style="font-size: 1.05rem;">Informasi &amp; Matriks Peran</h5>
                        <p class="text-muted mb-0" style="font-size: 0.82rem;">
                            Slug peran: <code class="text-muted">{{ $role->name }}</code>
                            &middot; Digunakan oleh <strong class="text-dark">{{ (int) ($role->users_count ?? 0) }} akun</strong>
                        </p>
                    </div>
                </div>
                @if (! $isSuperadminRole)
                    <span class="jigate-tag jigate-tag-green sa-mono" id="permGlobalSummary" style="font-size: 0.78rem;">
                        {{ count($initialIds) }} / {{ $totalPermsAvailable }} izin aktif
                    </span>
                @endif
            </div>

            <form
                action="{{ route('superadmin.roles.update', $role->id) }}"
                method="POST"
                id="saRolePermissionForm"
                data-role-name="{{ $role->display_name }}"
                data-users-count="{{ (int) ($role->users_count ?? 0) }}"
                data-is-superadmin="{{ $isSuperadminRole ? '1' : '0' }}"
                data-initial-perms='@json(array_values($assignedPermissionIds))'>
                @csrf
                @method('PUT')

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="form-group mb-0">
                            <label class="fw-bold">Nama Slug</label>
                            <input type="text" class="form-control" value="{{ $role->name }}" disabled readonly>
                            <small class="text-muted">Nama slug sistem terkunci untuk mencegah kegagalan relasi kode.</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group mb-0">
                            <label class="fw-bold">Nama Tampilan <span class="text-danger">*</span></label>
                            <input type="text" name="display_name" class="form-control" value="{{ old('display_name', $role->display_name) }}" required>
                        </div>
                    </div>
                </div>

                <div class="form-group mt-3 mb-0">
                    <label class="fw-bold">Deskripsi Peran</label>
                    <textarea name="description" class="form-control" rows="2">{{ old('description', $role->description) }}</textarea>
                </div>

                @if ($isSuperadminRole)
                    <div class="app-alert app-alert-info mt-4" role="alert">
                        <div class="d-flex align-items-start">
                            <i class="fa fa-shield-halved me-2 mt-1"></i>
                            <span>Peran <strong>Superadmin</strong> memiliki hak akses penuh (<em>Wildcard</em>) ke seluruh fitur konsol sistem secara otomatis dan dilindungi dari penguncian akses.</span>
                        </div>
                    </div>
                @else
                    <hr class="my-4" style="border-color: var(--oripio-border-subtle);">

                    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                        <div class="d-flex align-items-center">
                            <div class="page-head-icon" style="width: 36px; height: 36px; flex-basis: 36px; font-size: 0.9rem; margin-right: 10px;">
                                <i class="fa fa-lock"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold text-dark mb-0" style="font-size: 0.95rem;">Matriks Hak Akses Modul</h6>
                                <p class="text-muted mb-0" style="font-size: 0.78rem;">
                                    Hanya menampilkan modul operasional yang relevan bagi peran <strong>{{ $role->display_name }}</strong>. Perubahan langsung berlaku ke menu dan akses route.
                                </p>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-oripio-light" id="toggleAllBtn" data-perm-toggle-all>
                            <i class="fa fa-square-check me-1"></i> Pilih Semua
                        </button>
                    </div>

                    <div class="perm-grid">
                        @forelse ($permissions as $group => $perms)
                            @php $groupSlug = Str::slug($group); @endphp
                            <div class="perm-grid-item">
                                <div class="card perm-card">
                                    <div class="card-header d-flex justify-content-between align-items-center gap-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.88rem;">{{ $group }}</h6>
                                            <span class="jigate-tag jigate-tag-gray sa-mono" data-group-counter="{{ $groupSlug }}" style="font-size: 0.7rem; padding: 2px 7px !important;">
                                                0/{{ $perms->count() }}
                                            </span>
                                        </div>
                                        <button type="button"
                                            class="btn btn-sm btn-oripio-light"
                                            data-perm-toggle-group="{{ $groupSlug }}"
                                            style="font-size: 0.72rem; padding: 4px 10px;">
                                            Pilih Modul
                                        </button>
                                    </div>
                                    <div class="card-body">
                                        @foreach ($perms as $p)
                                            @php $checked = in_array((int) $p->id, $initialIds, true); @endphp
                                            <div class="form-check">
                                                <input
                                                    class="form-check-input perm-check perm-group-{{ $groupSlug }}"
                                                    type="checkbox"
                                                    name="permissions[]"
                                                    value="{{ $p->id }}"
                                                    id="perm_{{ $p->id }}"
                                                    data-group-slug="{{ $groupSlug }}"
                                                    data-perm-label="{{ $p->display_name }}"
                                                    {{ $checked ? 'checked' : '' }}>
                                                <label class="form-check-label" for="perm_{{ $p->id }}" title="Kode izin: {{ $p->name }}">
                                                    <strong>{{ $p->display_name }}</strong>
                                                </label>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="perm-grid-item" style="column-span: all;">
                                <p class="text-muted mb-0">Belum ada daftar permission master yang terdaftar.</p>
                            </div>
                        @endforelse
                    </div>
                @endif

                <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 mt-4 pt-3" style="border-top: 1px solid var(--oripio-border-subtle);">
                    <a href="{{ route('superadmin.roles.index') }}" wire:navigate class="btn btn-oripio-light">Batal</a>
                    <button type="button" class="btn btn-oripio-primary" id="saSaveRoleBtn">
                        <i class="fa fa-save me-1"></i> Simpan Perubahan Hak Akses
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        function syncPermissionUi() {
            var form = document.getElementById('saRolePermissionForm');
            if (!form) return;

            var allBoxes = Array.prototype.slice.call(form.querySelectorAll('.perm-check'));
            var checkedCount = allBoxes.filter(function (cb) { return cb.checked; }).length;
            var totalCount = allBoxes.length;

            var globalBadge = document.getElementById('permGlobalSummary');
            if (globalBadge) {
                globalBadge.textContent = checkedCount + ' / ' + totalCount + ' izin aktif';
                globalBadge.classList.toggle('jigate-tag-rose', checkedCount === 0);
                globalBadge.classList.toggle('jigate-tag-green', checkedCount > 0);
            }

            var allBtn = document.getElementById('toggleAllBtn');
            if (allBtn) {
                var allSelected = totalCount > 0 && checkedCount === totalCount;
                allBtn.innerHTML = allSelected
                    ? '<i class="fa fa-square me-1"></i> Batal Pilih Semua'
                    : '<i class="fa fa-square-check me-1"></i> Pilih Semua';
            }

            form.querySelectorAll('[data-perm-toggle-group]').forEach(function (btn) {
                var slug = btn.getAttribute('data-perm-toggle-group');
                var boxes = Array.prototype.slice.call(form.querySelectorAll('.perm-group-' + slug));
                var groupChecked = boxes.filter(function (cb) { return cb.checked; }).length;
                var allGroupChecked = boxes.length > 0 && groupChecked === boxes.length;

                btn.textContent = allGroupChecked ? 'Batal Modul' : 'Pilih Modul';

                var counter = form.querySelector('[data-group-counter="' + slug + '"]');
                if (counter) {
                    counter.textContent = groupChecked + '/' + boxes.length;
                    counter.classList.toggle('jigate-tag-green', groupChecked > 0);
                    counter.classList.toggle('jigate-tag-gray', groupChecked === 0);
                }
            });
        }

        function bindRoleMatrix() {
            var form = document.getElementById('saRolePermissionForm');
            if (!form || form.dataset.matrixBound === '1') {
                syncPermissionUi();
                return;
            }
            form.dataset.matrixBound = '1';

            // Delegasi klik untuk Pilih Semua & Pilih Modul (aman pada wire:navigate)
            form.addEventListener('click', function (e) {
                var allBtn = e.target.closest('[data-perm-toggle-all]');
                if (allBtn) {
                    e.preventDefault();
                    var allBoxes = Array.prototype.slice.call(form.querySelectorAll('.perm-check'));
                    var shouldCheck = allBoxes.some(function (cb) { return !cb.checked; });
                    allBoxes.forEach(function (cb) { cb.checked = shouldCheck; });
                    syncPermissionUi();
                    return;
                }

                var groupBtn = e.target.closest('[data-perm-toggle-group]');
                if (groupBtn) {
                    e.preventDefault();
                    var slug = groupBtn.getAttribute('data-perm-toggle-group');
                    var boxes = Array.prototype.slice.call(form.querySelectorAll('.perm-group-' + slug));
                    var shouldCheckGroup = boxes.some(function (cb) { return !cb.checked; });
                    boxes.forEach(function (cb) { cb.checked = shouldCheckGroup; });
                    syncPermissionUi();
                }
            });

            form.addEventListener('change', function (e) {
                if (e.target && e.target.classList && e.target.classList.contains('perm-check')) {
                    syncPermissionUi();
                }
            });

            var saveBtn = document.getElementById('saSaveRoleBtn');
            if (saveBtn) {
                saveBtn.addEventListener('click', function () {
                    if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
                        return;
                    }

                    var isSuperadmin = form.getAttribute('data-is-superadmin') === '1';
                    var roleName = form.getAttribute('data-role-name') || 'Peran ini';
                    var usersCount = parseInt(form.getAttribute('data-users-count') || '0', 10);

                    if (isSuperadmin) {
                        form.submit();
                        return;
                    }

                    var initialIds = [];
                    try {
                        initialIds = JSON.parse(form.getAttribute('data-initial-perms') || '[]').map(Number);
                    } catch (err) {
                        initialIds = [];
                    }

                    var allBoxes = Array.prototype.slice.call(form.querySelectorAll('.perm-check'));
                    var currentIds = [];
                    var addedLabels = [];
                    var removedLabels = [];

                    allBoxes.forEach(function (cb) {
                        var id = parseInt(cb.value, 10);
                        var label = cb.getAttribute('data-perm-label') || cb.value;
                        var wasChecked = initialIds.indexOf(id) !== -1;

                        if (cb.checked) {
                            currentIds.push(id);
                            if (!wasChecked) addedLabels.push(label);
                        } else if (wasChecked) {
                            removedLabels.push(label);
                        }
                    });

                    var hasRevocation = removedLabels.length > 0 || currentIds.length === 0;
                    var summaryLines = [
                        '<div style="text-align:left; font-size:0.88rem; line-height:1.55;">',
                        '<p class="mb-2">Perubahan hak akses untuk <strong>' + roleName + '</strong> akan <strong>langsung berlaku</strong> bagi <strong>' + usersCount + ' akun</strong> yang menggunakan peran ini.</p>',
                        '<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:10px 12px; margin-bottom:10px;">',
                        '<div><strong>Total izin aktif:</strong> ' + currentIds.length + ' dari ' + allBoxes.length + ' modul</div>',
                        '<div style="color:#047857;"><strong>Ditambahkan:</strong> +' + addedLabels.length + (addedLabels.length ? ' (' + addedLabels.slice(0, 4).join(', ') + (addedLabels.length > 4 ? ', ...' : '') + ')' : '') + '</div>',
                        '<div style="color:#b91c1c;"><strong>Dicabut:</strong> -' + removedLabels.length + (removedLabels.length ? ' (' + removedLabels.slice(0, 4).join(', ') + (removedLabels.length > 4 ? ', ...' : '') + ')' : '') + '</div>',
                        '</div>',
                        hasRevocation
                            ? '<p class="mb-0" style="color:#b91c1c; font-weight:600;">Peringatan: Pengguna dengan peran ini akan segera kehilangan akses ke menu dan fitur yang dicabut.</p>'
                            : '<p class="mb-0 text-muted">Pastikan daftar modul yang dipilih sudah sesuai dengan wewenang peran.</p>',
                        '</div>'
                    ].join('');

                    window.sentraConfirm({
                        title: hasRevocation ? 'Peringatan Perubahan Hak Akses' : 'Konfirmasi Hak Akses Peran',
                        html: summaryLines,
                        variant: hasRevocation ? 'danger' : 'primary',
                        confirmText: 'Ya, Simpan Hak Akses',
                        cancelText: 'Batal',
                        wide: true
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            }

            syncPermissionUi();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bindRoleMatrix);
        } else {
            bindRoleMatrix();
        }
        document.addEventListener('livewire:navigated', bindRoleMatrix);
    })();
</script>
@endpush
