{{-- NAV HEADER BRAND & LOGO (MATCHING IMAGE #1) --}}
<div class="nav-header">
    <a href="{{ route('superadmin.dashboard') }}" wire:navigate class="brand-logo d-flex align-items-center px-3"
        style="text-decoration: none;">
        <div class="d-flex align-items-center">
            @if ($appLogo = \App\Models\SystemSetting::get('app_logo'))
                <img src="{{ asset($appLogo) }}" alt="Logo"
                    style="height: 50px; width: auto; object-fit: contain;">
            @else
                <img src="{{ asset('admin/assets_2/images/logo_nganjuk.png') }}" alt="Logo Sentra"
                    style="height: 50px; width: auto; object-fit: contain;">
            @endif
            <div class="brand-title ms-3" style="min-width: 0; overflow: hidden;">
                {{-- Mask reveal hanya diputar sekali, tepat pada halaman pertama
                     setelah superadmin login; penanda sesi langsung dikonsumsi
                     (pull) agar navigasi berikutnya tidak beranimasi lagi. --}}
                @php $brandIntro = session()->pull('superadmin_brand_intro', false); @endphp
                <span class="sa-brand-title-name {{ $brandIntro ? 'brand-unveil' : '' }}"
                    style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">{{ \App\Models\SystemSetting::get('app_name', 'SENTRA') }}</span>
            </div>
        </div>
    </a>

    {{-- Tombol buka/tutup sidebar dipisah dari link brand agar klik tidak
         memicu navigasi ke dashboard. --}}
    <button type="button" class="nav-control" title="Buka / tutup menu" aria-label="Buka atau tutup menu" aria-expanded="false">
        <div class="hamburger" style="color: var(--text-muted);">
            <span class="line" style="background: var(--text-muted);"></span>
            <span class="line" style="background: var(--text-muted);"></span>
            <span class="line" style="background: var(--text-muted);"></span>
        </div>
    </button>
</div>

{{-- TOPBAR SUPERADMIN (MATCHING JIGATE TOP BAR) --}}
<div class="header" style="background: var(--surface) !important; border-bottom: 1px solid var(--border) !important;">
    <div class="header-content">
        <nav class="navbar navbar-expand h-100">
            <div class="collapse navbar-collapse justify-content-between h-100">
                {{-- LEFT: MODERN PILL SEARCH (MATCHING JIGATE REFERENCE) --}}
                <div class="header-left d-flex align-items-center">
                </div>

                {{-- RIGHT UTILITIES: NOTIFICATIONS, APPS, USER PROFILE --}}
                <ul class="navbar-nav header-right d-flex align-items-center mb-0">
                    {{-- USER PROFILE TRIGGER (Arsitektural 8px, tanpa dot avatar) --}}
                    @php
                        $saAvatarUrl = Auth::user()?->avatar_url
                            ?: 'https://ui-avatars.com/api/?name=' . urlencode(Auth::user()->nama ?? 'Superadmin Sentra') . '&background=059669&color=FFFFFF&bold=true&size=40';
                    @endphp
                    <li class="nav-item dropdown header-profile">
                        <a class="nav-link d-flex align-items-center sa-profile-trigger" href="#" role="button" data-toggle="dropdown" aria-expanded="false">
                            <div class="me-2">
                                <img src="{{ $saAvatarUrl }}" alt="Avatar" class="sa-profile-avatar">
                            </div>
                            <div class="d-none d-md-block text-start me-2">
                                <span class="fw-bold text-dark d-block" style="font-size: 0.84rem; line-height: 1.15;">
                                    {{ Auth::user()->nama ?? 'Superadmin' }}
                                </span>
                                <small class="text-muted" style="font-size: 0.7rem;">Superadmin</small>
                            </div>
                            <i class="fa fa-chevron-down text-muted" style="font-size: 0.68rem;"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right sa-profile-dropdown">
                            <div class="px-3 py-2 border-bottom mb-1">
                                <span class="text-muted small d-block">Masuk sebagai</span>
                                <strong class="text-dark" style="font-size: 0.85rem;">{{ Auth::user()->email ?? 'superadmin@sentra.com' }}</strong>
                            </div>
                            <a href="{{ route('superadmin.profile.edit') }}" wire:navigate class="dropdown-item">
                                <i class="fa fa-user text-muted me-2"></i> Profil Saya
                            </a>
                            <div class="dropdown-divider my-1"></div>
                            <form method="POST" action="{{ route('logout') }}" id="superadmin-logout-form">
                                @csrf
                                <button type="button" class="dropdown-item text-danger" onclick="confirmSuperadminLogout()">
                                    <i class="fa fa-sign-out-alt text-danger me-2"></i> Logout
                                </button>
                            </form>
                        </div>
                    </li>
                </ul>
            </div>
        </nav>
    </div>
</div>

<script data-navigate-once>
    function confirmSuperadminLogout() {
        window.sentraConfirm({
            title: 'Keluar dari Konsol Superadmin?',
            text: 'Sesi Anda akan diakhiri dan Anda perlu masuk kembali untuk mengakses konsol ini.',
            variant: 'logout',
            confirmText: 'Ya, Logout',
            cancelText: 'Batal'
        }).then(function (result) {
            if (result.isConfirmed) {
                var form = document.getElementById('superadmin-logout-form');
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

    // Keyboard shortcut CMD/CTRL + K focus search
    document.addEventListener('keydown', function(e) {
        if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
            e.preventDefault();
            const input = document.getElementById('globalSearchInput');
            if (input) input.focus();
        }
    });
</script>
