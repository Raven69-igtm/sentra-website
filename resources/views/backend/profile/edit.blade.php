@extends($layout)

@section('title', 'Profil Saya')

@section($sectionName)
@php
    $namaUser = $user->nama ?? 'Admin';
    $namaParts = preg_split('/\s+/', trim($namaUser));
    $initials = mb_strtoupper(mb_substr($namaParts[0] ?? 'A', 0, 1) . mb_substr($namaParts[1] ?? '', 0, 1));
    $avatarUrl = $user->avatar_url;
@endphp

<div class="container-fluid instansi-profile-page">
    @include('backend.components.page-header', [
        'title' => 'Profil Saya',
        'subtitle' => 'Kelola foto profil, informasi pribadi, dan keamanan akun ' . $instansiLabel . ' Anda.',
        'icon' => 'fa-user-circle',
    ])

    @include('backend.components.alerts')

    <div class="row instansi-profile-grid">
        {{-- KARTU 1: DATA PROFIL & FOTO PROFIL --}}
        <div class="col-xl-7 mb-4" data-reveal style="--d: 40ms;">
            <div class="card instansi-profile-card h-100">
                <div class="card-header instansi-profile-card-head">
                    <div class="instansi-profile-card-icon" aria-hidden="true">
                        <i class="fa-solid fa-id-card"></i>
                    </div>
                    <div class="instansi-profile-card-heading">
                        <h5 class="card-title mb-0">Data Profil &amp; Foto</h5>
                        <p class="instansi-profile-card-sub mb-0">Perbarui foto profil, nama lengkap, email, dan nomor telepon Anda.</p>
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ $routes['update'] }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        {{-- BLOK FOTO PROFIL & IDENTITAS --}}
                        <div class="instansi-profile-banner mb-4">
                            <div class="instansi-profile-avatar">
                                <img id="instansiAvatarPreview"
                                     src="{{ $avatarUrl ?? '' }}"
                                     alt="Foto Profil {{ $namaUser }}"
                                     style="{{ $avatarUrl ? 'display: block;' : 'display: none;' }}">
                                <span id="instansiAvatarInitials" style="{{ $avatarUrl ? 'display: none;' : 'display: inline;' }}">{{ $initials }}</span>
                            </div>

                            <div class="instansi-profile-banner-body">
                                <div class="instansi-profile-identity">
                                    <div class="instansi-profile-name">{{ $namaUser }}</div>
                                    <div class="instansi-profile-badges">
                                        <span class="instansi-profile-role-pill">{{ $user->role_display_name }}</span>
                                        <span class="instansi-profile-status-pill {{ $user->is_active ? 'is-active' : 'is-inactive' }}">
                                            <span class="instansi-profile-status-dot" aria-hidden="true"></span>
                                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>
                                </div>

                                <div class="instansi-profile-photo-label">Foto Profil</div>
                                <div class="instansi-profile-photo-hint">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</div>

                                <div class="instansi-profile-avatar-actions">
                                    <label for="instansiAvatarInput" class="btn btn-sm instansi-profile-btn-soft mb-0">
                                        <i class="fa-solid fa-camera" aria-hidden="true"></i>
                                        <span>Pilih Foto</span>
                                    </label>
                                    <input type="file"
                                           id="instansiAvatarInput"
                                           name="avatar"
                                           accept="image/jpeg,image/png,image/webp"
                                           class="d-none">
                                    @if ($avatarUrl)
                                        <button type="button"
                                                class="btn btn-sm instansi-profile-btn-danger"
                                                onclick="confirmDeleteInstansiAvatar()">
                                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                            <span>Hapus Foto</span>
                                        </button>
                                    @endif
                                    <span id="instansiAvatarFileName" class="instansi-profile-filename"></span>
                                </div>
                            </div>
                        </div>

                        <div class="form-group mb-3">
                            <label for="profileNama" class="instansi-profile-label">Nama Lengkap</label>
                            <input id="profileNama"
                                   type="text"
                                   name="nama"
                                   class="form-control @error('nama') is-invalid @enderror"
                                   value="{{ old('nama', $user->nama) }}"
                                   required
                                   maxlength="50">
                            @error('nama')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-7 mb-3 mb-md-0">
                                <div class="form-group mb-0">
                                    <label for="profileEmail" class="instansi-profile-label">Email</label>
                                    <input id="profileEmail"
                                           type="email"
                                           name="email"
                                           class="form-control @error('email') is-invalid @enderror"
                                           value="{{ old('email', $user->email) }}"
                                           required
                                           maxlength="100">
                                    @error('email')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="form-group mb-0">
                                    <label for="profileNotelp" class="instansi-profile-label">Nomor Telepon</label>
                                    <input id="profileNotelp"
                                           type="text"
                                           name="notelp"
                                           class="form-control @error('notelp') is-invalid @enderror"
                                           value="{{ old('notelp', $user->notelp) }}"
                                           required
                                           maxlength="20">
                                    @error('notelp')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        {{-- Informasi saja: role & status TIDAK dapat diubah sendiri --}}
                        <div class="instansi-profile-readonly-section mb-4">
                            <div class="instansi-profile-readonly-grid">
                                <div class="instansi-profile-readonly-item">
                                    <span class="instansi-profile-readonly-label">Role</span>
                                    <div class="instansi-profile-readonly-value">
                                        <i class="fa-solid fa-user-shield" aria-hidden="true"></i>
                                        <span>{{ $user->role_display_name }}</span>
                                    </div>
                                </div>
                                <div class="instansi-profile-readonly-item">
                                    <span class="instansi-profile-readonly-label">Status Akun</span>
                                    <div class="instansi-profile-readonly-value">
                                        <span class="instansi-profile-status-pill {{ $user->is_active ? 'is-active' : 'is-inactive' }}">
                                            <span class="instansi-profile-status-dot" aria-hidden="true"></span>
                                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div class="instansi-profile-readonly-note">
                                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                                <span>Role dan status akun hanya dapat dikelola oleh Superadmin.</span>
                            </div>
                        </div>

                        <div class="instansi-profile-actions">
                            <button type="submit" class="btn btn-primary instansi-profile-submit">
                                <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                                <span>Simpan Perubahan</span>
                            </button>
                        </div>
                    </form>

                    @if ($avatarUrl)
                        <form id="instansiDeleteAvatarForm" action="{{ $routes['avatarDestroy'] }}" method="POST" class="d-none">
                            @csrf
                            @method('DELETE')
                        </form>
                    @endif
                </div>
            </div>
        </div>

        {{-- KARTU 2: GANTI PASSWORD --}}
        <div class="col-xl-5 mb-4" data-reveal style="--d: 100ms;">
            <div class="card instansi-profile-card h-100">
                <div class="card-header instansi-profile-card-head">
                    <div class="instansi-profile-card-icon" aria-hidden="true">
                        <i class="fa-solid fa-lock"></i>
                    </div>
                    <div class="instansi-profile-card-heading">
                        <h5 class="card-title mb-0">Ganti Password</h5>
                        <p class="instansi-profile-card-sub mb-0">Minimal 8 karakter, kombinasi huruf besar, huruf kecil, dan angka.</p>
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ $routes['password'] }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="form-group mb-3">
                            <label for="currentPassword" class="instansi-profile-label">Password Saat Ini</label>
                            <div class="instansi-pw-group @error('current_password') is-invalid @enderror">
                                <input id="currentPassword"
                                       type="password"
                                       name="current_password"
                                       class="form-control instansi-pw-input"
                                       autocomplete="current-password"
                                       placeholder="Masukkan password saat ini"
                                       required>
                                <button type="button" class="instansi-pw-toggle" data-toggle-pw="currentPassword" aria-label="Tampilkan password saat ini">
                                    <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            @error('current_password')
                                <div class="instansi-profile-field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-3">
                            <label for="newPassword" class="instansi-profile-label">Password Baru</label>
                            <div class="instansi-pw-group @error('password') is-invalid @enderror">
                                <input id="newPassword"
                                       type="password"
                                       name="password"
                                       class="form-control instansi-pw-input"
                                       autocomplete="new-password"
                                       placeholder="Minimal 8 karakter"
                                       required>
                                <button type="button" class="instansi-pw-toggle" data-toggle-pw="newPassword" aria-label="Tampilkan password baru">
                                    <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                            @error('password')
                                <div class="instansi-profile-field-error">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group mb-4">
                            <label for="confirmPassword" class="instansi-profile-label">Konfirmasi Password Baru</label>
                            <div class="instansi-pw-group">
                                <input id="confirmPassword"
                                       type="password"
                                       name="password_confirmation"
                                       class="form-control instansi-pw-input"
                                       autocomplete="new-password"
                                       placeholder="Ulangi password baru"
                                       required>
                                <button type="button" class="instansi-pw-toggle" data-toggle-pw="confirmPassword" aria-label="Tampilkan konfirmasi password baru">
                                    <i class="fa-regular fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <div class="instansi-profile-password-tips mb-4">
                            <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                            <span>Gunakan kata sandi yang unik dan jangan bagikan kredensial akun Anda kepada pihak lain.</span>
                        </div>

                        <div class="instansi-profile-actions">
                            <button type="submit" class="btn btn-primary instansi-profile-submit">
                                <i class="fa-solid fa-key" aria-hidden="true"></i>
                                <span>Ubah Password</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        function initInstansiProfile() {
            var input = document.getElementById('instansiAvatarInput');
            if (input && input.dataset.bound !== '1') {
                input.dataset.bound = '1';
                input.addEventListener('change', function () {
                    var file = input.files && input.files[0];
                    var nameEl = document.getElementById('instansiAvatarFileName');
                    if (!file) {
                        if (nameEl) nameEl.textContent = '';
                        return;
                    }
                    if (nameEl) nameEl.textContent = file.name;

                    var reader = new FileReader();
                    reader.onload = function (ev) {
                        var img = document.getElementById('instansiAvatarPreview');
                        var initSpan = document.getElementById('instansiAvatarInitials');
                        if (img) {
                            img.src = ev.target.result;
                            img.style.display = 'block';
                        }
                        if (initSpan) initSpan.style.display = 'none';
                    };
                    reader.readAsDataURL(file);
                });
            }

            document.querySelectorAll('[data-toggle-pw]').forEach(function (btn) {
                if (btn.dataset.bound === '1') return;
                btn.dataset.bound = '1';
                btn.addEventListener('click', function () {
                    var target = document.getElementById(btn.getAttribute('data-toggle-pw'));
                    if (!target) return;
                    var isHidden = target.type === 'password';
                    target.type = isHidden ? 'text' : 'password';
                    var icon = btn.querySelector('i');
                    if (icon) {
                        icon.classList.toggle('fa-eye', !isHidden);
                        icon.classList.toggle('fa-eye-slash', isHidden);
                    }
                });
            });
        }

        window.confirmDeleteInstansiAvatar = function () {
            var form = document.getElementById('instansiDeleteAvatarForm');
            if (!form) return;

            window.sentraConfirm({
                title: 'Hapus Foto Profil?',
                text: 'Avatar Anda akan dikembalikan ke tampilan inisial.',
                variant: 'danger',
                icon: 'fa-trash-can',
                confirmText: 'Ya, Hapus Foto',
                cancelText: 'Batal'
            }).then(function (result) {
                if (result.isConfirmed) form.submit();
            });
        };

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initInstansiProfile);
        } else {
            initInstansiProfile();
        }
        document.addEventListener('livewire:navigated', initInstansiProfile);
    })();
</script>
@endsection
