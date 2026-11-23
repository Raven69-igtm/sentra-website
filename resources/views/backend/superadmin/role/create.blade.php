@extends('backend.superadmin.layout.superadmin_layout')

@section('admin')
<div class="container-fluid px-4">
    @include('backend.superadmin.components.page-header', [
        'title' => 'Tambah Role Baru',
        'subtitle' => 'Definisikan peran baru beserta batasan izin akses modul.',
        'icon' => 'fa-plus',
        'actionUrl' => route('superadmin.roles.index'),
        'actionLabel' => 'Kembali ke Daftar',
        'actionIcon' => 'fa-arrow-left',
        'actionClass' => 'btn-oripio-light',
    ])

    @include('backend.superadmin.components.alerts')

    @php
        $totalPermsAvailable = $permissions->flatten()->count();
        $oldPerms = is_array(old('permissions')) ? array_map('intval', old('permissions')) : [];
    @endphp

    <div class="card p-2" data-reveal style="--d: 40ms;">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
                <div class="d-flex align-items-center">
                    <div class="page-head-icon" style="width: 40px; height: 40px; flex-basis: 40px; font-size: 0.95rem;">
                        <i class="fa fa-id-badge"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold text-dark mb-0" style="font-size: 1.05rem;">Informasi Peran Baru</h5>
                        <p class="text-muted mb-0" style="font-size: 0.82rem;">Isi identitas peran, lalu tentukan hak akses modulnya.</p>
                    </div>
                </div>
                <span class="jigate-tag jigate-tag-gray sa-mono" id="permGlobalSummary" style="font-size: 0.78rem;">
                    {{ count($oldPerms) }} / {{ $totalPermsAvailable }} izin aktif
                </span>
            </div>

            <form action="{{ route('superadmin.roles.store') }}" method="POST" id="saRoleCreateForm">
                @csrf

                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="form-group mb-0">
                            <label class="fw-bold">Nama Slug (Identitas Sistem) <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" required placeholder="Contoh: konselor_ahli">
                            <small class="text-muted">Spasi/huruf besar akan dinormalisasi otomatis menjadi huruf kecil dan garis bawah. Contoh: "Konselor Ahli" menjadi <code>konselor_ahli</code>.</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group mb-0">
                            <label class="fw-bold">Nama Tampilan <span class="text-danger">*</span></label>
                            <input type="text" name="display_name" id="saCreateRoleDisplayName" class="form-control" value="{{ old('display_name') }}" required placeholder="Contoh: Konselor Ahli">
                        </div>
                    </div>
                </div>

                <div class="form-group mt-3 mb-0">
                    <label class="fw-bold">Deskripsi Peran</label>
                    <textarea name="description" class="form-control" rows="2" placeholder="Jelaskan tanggung jawab atau wewenang peran ini">{{ old('description') }}</textarea>
                </div>

                <hr class="my-4" style="border-color: var(--oripio-border-subtle);">

                <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                    <div class="d-flex align-items-center">
                        <div class="page-head-icon" style="width: 36px; height: 36px; flex-basis: 36px; font-size: 0.9rem; margin-right: 10px;">
                            <i class="fa fa-lock"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0" style="font-size: 0.95rem;">Matriks Hak Akses Modul</h6>
                            <p class="text-muted mb-0" style="font-size: 0.78rem;">Pilih izin modul operasional yang dapat diakses oleh peran ini.</p>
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
                                        <div class="form-check">
                                            <input
                                                class="form-check-input perm-check perm-group-{{ $groupSlug }}"
                                                type="checkbox"
                                                name="permissions[]"
                                                value="{{ $p->id }}"
                                                id="perm_{{ $p->id }}"
                                                data-group-slug="{{ $groupSlug }}"
                                                data-perm-label="{{ $p->display_name }}"
                                                {{ in_array((int) $p->id, $oldPerms, true) ? 'checked' : '' }}>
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

                <div class="d-flex flex-wrap justify-content-end align-items-center gap-2 mt-4 pt-3" style="border-top: 1px solid var(--oripio-border-subtle);">
                    <a href="{{ route('superadmin.roles.index') }}" wire:navigate class="btn btn-oripio-light">Batal</a>
                    <button type="button" class="btn btn-oripio-primary" id="saCreateRoleBtn">
                        <i class="fa fa-save me-1"></i> Simpan Role Baru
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
        function syncCreatePermissionUi() {
            var form = document.getElementById('saRoleCreateForm');
            if (!form) return;

            var allBoxes = Array.prototype.slice.call(form.querySelectorAll('.perm-check'));
            var checkedCount = allBoxes.filter(function (cb) { return cb.checked; }).length;
            var totalCount = allBoxes.length;

            var globalBadge = document.getElementById('permGlobalSummary');
            if (globalBadge) {
                globalBadge.textContent = checkedCount + ' / ' + totalCount + ' izin aktif';
                globalBadge.classList.toggle('jigate-tag-green', checkedCount > 0);
                globalBadge.classList.toggle('jigate-tag-gray', checkedCount === 0);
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

        function bindCreateRoleMatrix() {
            var form = document.getElementById('saRoleCreateForm');
            if (!form || form.dataset.matrixBound === '1') {
                syncCreatePermissionUi();
                return;
            }
            form.dataset.matrixBound = '1';

            form.addEventListener('click', function (e) {
                var allBtn = e.target.closest('[data-perm-toggle-all]');
                if (allBtn) {
                    e.preventDefault();
                    var allBoxes = Array.prototype.slice.call(form.querySelectorAll('.perm-check'));
                    var shouldCheck = allBoxes.some(function (cb) { return !cb.checked; });
                    allBoxes.forEach(function (cb) { cb.checked = shouldCheck; });
                    syncCreatePermissionUi();
                    return;
                }

                var groupBtn = e.target.closest('[data-perm-toggle-group]');
                if (groupBtn) {
                    e.preventDefault();
                    var slug = groupBtn.getAttribute('data-perm-toggle-group');
                    var boxes = Array.prototype.slice.call(form.querySelectorAll('.perm-group-' + slug));
                    var shouldCheckGroup = boxes.some(function (cb) { return !cb.checked; });
                    boxes.forEach(function (cb) { cb.checked = shouldCheckGroup; });
                    syncCreatePermissionUi();
                }
            });

            form.addEventListener('change', function (e) {
                if (e.target && e.target.classList && e.target.classList.contains('perm-check')) {
                    syncCreatePermissionUi();
                }
            });

            var saveBtn = document.getElementById('saCreateRoleBtn');
            if (saveBtn) {
                saveBtn.addEventListener('click', function () {
                    if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
                        return;
                    }

                    var nameInput = document.getElementById('saCreateRoleDisplayName');
                    var roleName = (nameInput && nameInput.value.trim()) ? nameInput.value.trim() : 'Role Baru';
                    var allBoxes = Array.prototype.slice.call(form.querySelectorAll('.perm-check'));
                    var checkedCount = allBoxes.filter(function (cb) { return cb.checked; }).length;

                    window.sentraConfirm({
                        title: checkedCount === 0 ? 'Peringatan: Tanpa Hak Akses' : 'Konfirmasi Pembuatan Role',
                        html: '<div style="text-align:left; font-size:0.875rem; line-height:1.58;">'
                            + '<p class="mb-2">Anda akan membuat peran <strong>' + roleName + '</strong> dengan <strong>' + checkedCount + ' dari ' + allBoxes.length + ' izin modul</strong>.</p>'
                            + (checkedCount === 0
                                ? '<p class="mb-0" style="color:#DC2626; font-weight:600;">Belum ada izin modul yang dipilih. Pengguna dengan peran ini tidak akan dapat mengakses modul operasional hingga izin ditambahkan.</p>'
                                : '<p class="mb-0 text-muted">Pastikan hak akses yang diberikan sudah sesuai dengan wewenang peran baru ini.</p>')
                            + '</div>',
                        variant: checkedCount === 0 ? 'warning' : 'primary',
                        confirmText: 'Ya, Simpan Role Baru',
                        cancelText: 'Batal',
                        wide: true
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            form.submit();
                        }
                    });
                });
            }

            syncCreatePermissionUi();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', bindCreateRoleMatrix);
        } else {
            bindCreateRoleMatrix();
        }
        document.addEventListener('livewire:navigated', bindCreateRoleMatrix);
    })();
</script>
@endpush
