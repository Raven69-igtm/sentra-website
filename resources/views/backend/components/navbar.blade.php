@php
    $user = Auth::user();
    $isDinsos = $user && $user->isAdminDinsos();
    $appName = \App\Models\SystemSetting::get('app_name', 'SENTRA');

    // Identitas instansi (Civic Command: pembeda jelas antara UPTD PPA & Dinas Sosial)
    $instansiLabel = $isDinsos ? 'Dinas Sosial Nganjuk' : 'UPTD PPA Nganjuk';
    $instansiShort = $isDinsos ? 'Dinas Sosial' : 'UPTD PPA';
    $roleLabel = $isDinsos ? 'Admin Dinsos' : 'Admin PPA';
    $homeRoute = $isDinsos ? route('dinsos.dashboard') : route('dashboard');
    $accent = $isDinsos ? '#EA580C' : '#059669';

    // Konteks halaman aktif untuk bilah topbar kiri
    $sectionLabel = 'Ringkasan Operasional';
    if (request()->routeIs('dashboard') || request()->routeIs('dinsos.dashboard')) {
        $sectionLabel = 'Dashboard';
    } elseif (request()->routeIs('laporan_proses')) {
        $sectionLabel = 'Laporan Diproses';
    } elseif (request()->routeIs('selesai')) {
        $sectionLabel = 'Arsip Laporan Selesai';
    } elseif (request()->routeIs('laporan.show')) {
        $sectionLabel = 'Detail Laporan';
    } elseif (request()->routeIs('laporan.edit')) {
        $sectionLabel = 'Sunting Laporan';
    } elseif (request()->routeIs('laporan_cepat*') || request()->routeIs('dinsos.laporan_cepat*')) {
        $sectionLabel = 'Laporan Cepat';
    } elseif (request()->routeIs('dinsos.laporan.*')) {
        $sectionLabel = 'Laporan PJSRK';
    } elseif (request()->routeIs('dinsos.layanan')) {
        $layananSlug = (string) request()->route('layanan');
        $sectionLabel = \App\Models\Laporan::LAYANAN_PJSRK[$layananSlug] ?? 'Layanan PJSRK';
    } elseif (request()->routeIs('rekapan')) {
        $sectionLabel = 'Rekapan Laporan';
    } elseif (request()->routeIs('chat.*')) {
        $sectionLabel = 'Chat Konsultasi';
    } elseif (request()->routeIs('admin.profile.*') || request()->routeIs('dinsos.profile.*')) {
        $sectionLabel = 'Profil Saya';
    }

    $todayLabel = \Carbon\Carbon::now()->locale('id')->translatedFormat('d M Y');

    // Inisial avatar & foto profil jika sudah diunggah
    $namaUser = $user->nama ?? 'Admin';
    $namaParts = preg_split('/\s+/', trim($namaUser));
    $initials = mb_strtoupper(mb_substr($namaParts[0] ?? 'A', 0, 1) . mb_substr($namaParts[1] ?? '', 0, 1));
    $avatarUrl = $user?->avatar_url;
    $profileRoute = $isDinsos ? route('dinsos.profile.edit') : route('admin.profile.edit');
@endphp

{{-- ============================================================
     NAV HEADER — brand instansi (logo + nama aplikasi + sub-label)
     Hamburger dipisah dari tautan brand agar klik tidak bernavigasi.
     ============================================================ --}}
<div class="nav-header">
    <a href="{{ $homeRoute }}" wire:navigate class="brand-logo" title="{{ $appName }} — {{ $instansiLabel }}">
        @if ($appLogo = \App\Models\SystemSetting::get('app_logo'))
            <img src="{{ asset($appLogo) }}" alt="Logo {{ $instansiLabel }}">
        @else
            <img src="{{ asset('admin/assets_2/images/logo_nganjuk.png') }}" alt="Logo {{ $instansiLabel }}">
        @endif
        <span class="brand-meta">
            <span class="brand-name">{{ $appName }}</span>
            <span class="brand-sub">{{ $instansiLabel }}</span>
        </span>
    </a>

    <button type="button" class="nav-control" title="Buka / tutup menu" aria-label="Buka atau tutup menu" aria-expanded="false">
        <div class="hamburger">
            <span class="line"></span><span class="line"></span><span class="line"></span>
        </div>
    </button>
</div>

{{-- ============================================================
     TOPBAR — notifikasi + chip profil
     ============================================================ --}}
<div class="header">
    <div class="header-content">
        <nav class="navbar navbar-expand">
            <div class="collapse navbar-collapse justify-content-between">
                <div class="header-left d-none d-lg-flex align-items-center">
                    <div class="topbar-context">
                        <span class="topbar-unit-text">{{ $instansiShort }}</span>
                        <span class="topbar-sep" aria-hidden="true">/</span>
                        <span class="topbar-section">{{ $sectionLabel }}</span>
                    </div>
                </div>

                <ul class="navbar-nav header-right">
                    <li class="nav-item d-none d-xl-flex align-items-center">
                        <span class="topbar-date" title="Tanggal operasional">{{ $todayLabel }}</span>
                    </li>
                    {{-- Notifikasi: komponen Livewire (polling 10 detik) --}}
                    <livewire:notifikasi-bell />

                    {{-- Chip profil --}}
                    <li class="nav-item dropdown header-profile">
                        <a class="nav-link" href="#" role="button" data-toggle="dropdown" aria-expanded="false">
                            <span class="profile-avatar" style="overflow: hidden;">
                                @if ($avatarUrl)
                                    <img src="{{ $avatarUrl }}" alt="Foto Profil {{ $namaUser }}" style="width: 100%; height: 100%; object-fit: cover; display: block;">
                                @else
                                    {{ $initials }}
                                @endif
                            </span>
                            <span class="profile-meta d-none d-md-block">
                                <span class="profile-name">{{ $namaUser }}</span>
                                <span class="profile-role">{{ $roleLabel }}</span>
                            </span>
                            <i class="fa fa-chevron-down text-muted" style="font-size: .7rem;"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right">
                            <div class="profile-head">
                                <span class="d-block text-muted" style="font-size: .75rem;">Masuk sebagai</span>
                                <strong class="d-block text-dark" style="font-size: .85rem;">
                                    {{ $user->email ?? '-' }}
                                </strong>
                            </div>
                            <a href="{{ $profileRoute }}" wire:navigate class="dropdown-item">
                                <i class="fa fa-user me-2"></i> Profil Saya
                            </a>
                            <form method="POST" action="{{ route('logout') }}" id="logout-form">
                                @csrf
                                <button type="button" class="dropdown-item text-danger" onclick="confirmLogout()">
                                    <i class="fa fa-sign-out-alt me-2"></i> Logout
                                </button>
                            </form>
                        </div>
                    </li>
                </ul>
            </div>
        </nav>
    </div>
</div>

<script>
    function confirmLogout() {
        window.sentraConfirm({
            title: 'Keluar dari {{ $roleLabel }}?',
            text: 'Sesi Anda akan diakhiri dan Anda perlu masuk kembali untuk mengakses panel ini.',
            variant: 'logout',
            confirmText: 'Ya, Logout',
            cancelText: 'Batal'
        }).then(function (result) {
            if (result.isConfirmed) {
                var form = document.getElementById('logout-form');
                if (!form) {
                    window.location.href = '{{ route("index") }}';
                    return;
                }

                fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: new FormData(form),
                    credentials: 'same-origin',
                    redirect: 'follow'
                }).then(function () {
                    window.location.href = '{{ route("index") }}';
                }).catch(function () {
                    window.location.href = '{{ route("index") }}';
                });
            }
        });
    }
</script>
