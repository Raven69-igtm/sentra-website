@extends('backend.superadmin.layout.superadmin_layout')

@section('admin')
@php
    $avatarUrl = $user->avatar_url;
    $fallbackAvatar = 'https://ui-avatars.com/api/?name=' . urlencode($user->nama ?? 'Superadmin Sentra') . '&background=059669&color=FFFFFF&bold=true&size=128';
@endphp

<div class="container-fluid px-4">
    @include('backend.superadmin.components.page-header', [
        'title' => 'Profil Saya',
        'subtitle' => 'Kelola foto profil, data pribadi, dan keamanan akun Superadmin Anda.',
        'icon' => 'fa-user',
    ])

    @include('backend.superadmin.components.alerts')

    <div class="row g-4">
        {{-- KARTU 1: DATA PROFIL & FOTO PROFIL --}}
        <div class="col-xl-7" data-reveal style="--d: 40ms;">
            <div class="card p-2 h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center mb-4">
                        <div class="me-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background: var(--primary-soft); border-radius: 8px; color: var(--primary); border: 1px solid var(--success-bd);">
                            <i class="fa fa-id-card" style="font-size: 1.05rem;"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark mb-0" style="font-size: 1.02rem;">Data Profil &amp; Foto</h5>
                            <p class="text-muted mb-0" style="font-size: 0.82rem;">Perbarui foto profil, nama, email, dan nomor telepon Anda.</p>
                        </div>
                    </div>

                    <form action="{{ route('superadmin.profile.update') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        {{-- BLOK FOTO PROFIL --}}
                        <div class="d-flex flex-wrap align-items-center gap-3 p-3 mb-4"
                             style="background: var(--surface-muted); border: 1px solid var(--border); border-radius: 10px;">
                            <div class="flex-shrink-0" style="width: 74px; height: 74px; border-radius: 10px; overflow: hidden; border: 1px solid var(--border); background: #059669;">
                                <img id="saAvatarPreview"
                                     src="{{ $avatarUrl ?: $fallbackAvatar }}"
                                     alt="Foto Profil {{ $user->nama }}"
                                     style="width: 100%; height: 100%; object-fit: cover; display: block;">
                            </div>
                            <div class="flex-grow-1" style="min-width: 200px;">
                                <div class="fw-semibold text-dark mb-1" style="font-size: 0.9rem;">Foto Profil</div>
                                <div class="text-muted mb-2" style="font-size: 0.78rem;">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <label for="saAvatarInput" class="btn btn-sm btn-oripio-light mb-0" style="cursor: pointer;">
                                        <i class="fa fa-camera me-1" aria-hidden="true"></i> Pilih Foto
                                    </label>
                                    <input type="file"
                                           id="saAvatarInput"
                                           name="avatar"
                                           accept="image/jpeg,image/png,image/webp"
                                           class="d-none">
                                    @if ($avatarUrl)
                                        <button type="button"
                                                class="btn btn-sm btn-oripio-light text-danger"
                                                onclick="confirmDeleteSaAvatar()">
                                            <i class="fa fa-trash-alt me-1" aria-hidden="true"></i> Hapus Foto
                                        </button>
                                    @endif
                                    <span id="saAvatarFileName" class="text-muted small"></span>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="fw-bold">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" value="{{ old('nama', $user->nama) }}" required maxlength="50">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-7">
                                <div class="form-group mb-0">
                                    <label class="fw-bold">Email</label>
                                    <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required maxlength="100">
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="form-group mb-0">
                                    <label class="fw-bold">Nomor Telepon</label>
                                    <input type="text" name="notelp" class="form-control" value="{{ old('notelp', $user->notelp) }}" required maxlength="20">
                                </div>
                            </div>
                        </div>

                        {{-- Informasi saja: role & status TIDAK dapat diubah dari halaman ini --}}
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label class="fw-bold">Role</label>
                                    <input type="text" class="form-control" value="{{ $user->role_display_name }}" disabled>
                                    <small class="text-muted">Role tidak dapat diubah dari halaman profil.</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label class="fw-bold">Status Akun</label>
                                    <input type="text" class="form-control" value="{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}" disabled>
                                    <small class="text-muted">Status akun hanya dapat diubah dari Kelola Akun.</small>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-oripio-primary">
                            <i class="fa fa-save me-2"></i> Simpan Perubahan
                        </button>
                    </form>

                    @if ($avatarUrl)
                        <form id="saDeleteAvatarForm" action="{{ route('superadmin.profile.avatar.destroy') }}" method="POST" class="d-none">
                            @csrf
                            @method('DELETE')
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- KARTU 2: GANTI PASSWORD --}}
        <div class="col-xl-5" data-reveal style="--d: 100ms;">
            <div class="card p-2 h-100">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center mb-4">
                        <div class="me-3 d-flex align-items-center justify-content-center" style="width: 42px; height: 42px; background: var(--primary-soft); border-radius: 8px; color: var(--primary); border: 1px solid var(--success-bd);">
                            <i class="fa fa-key" style="font-size: 1.05rem;"></i>
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark mb-0" style="font-size: 1.02rem;">Ganti Password</h5>
                            <p class="text-muted mb-0" style="font-size: 0.82rem;">Minimal 8 karakter, kombinasi huruf besar, kecil, dan angka.</p>
                        </div>
                    </div>

                    <form action="{{ route('superadmin.profile.password') }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="form-group mb-3">
                            <label class="fw-bold">Password Saat Ini</label>
                            <input type="password" name="current_password" class="form-control" autocomplete="current-password" required>
                        </div>

                        <div class="form-group mb-3">
                            <label class="fw-bold">Password Baru</label>
                            <input type="password" name="password" class="form-control" autocomplete="new-password" required>
                        </div>

                        <div class="form-group mb-4">
                            <label class="fw-bold">Konfirmasi Password Baru</label>
                            <input type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                        </div>

                        <button type="submit" class="btn btn-oripio-primary">
                            <i class="fa fa-key me-2"></i> Ubah Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        function initSaProfile() {
            var input = document.getElementById('saAvatarInput');
            if (input && input.dataset.bound !== '1') {
                input.dataset.bound = '1';
                input.addEventListener('change', function () {
                    var file = input.files && input.files[0];
                    var nameEl = document.getElementById('saAvatarFileName');
                    if (!file) {
                        if (nameEl) nameEl.textContent = '';
                        return;
                    }
                    if (nameEl) nameEl.textContent = file.name;

                    var reader = new FileReader();
                    reader.onload = function (ev) {
                        var img = document.getElementById('saAvatarPreview');
                        if (img) img.src = ev.target.result;
                    };
                    reader.readAsDataURL(file);
                });
            }
        }

        window.confirmDeleteSaAvatar = function () {
            var form = document.getElementById('saDeleteAvatarForm');
            if (!form) return;

            window.sentraConfirm({
                title: 'Hapus Foto Profil?',
                text: 'Avatar Anda akan dikembalikan ke tampilan default.',
                variant: 'danger',
                icon: 'fa-trash-can',
                confirmText: 'Ya, Hapus Foto',
                cancelText: 'Batal'
            }).then(function (result) {
                if (result.isConfirmed) form.submit();
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initSaProfile);
        } else {
            initSaProfile();
        }
        document.addEventListener('livewire:navigated', initSaProfile);
    })();
</script>
@endpush
