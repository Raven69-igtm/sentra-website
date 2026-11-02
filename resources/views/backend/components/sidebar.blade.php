@php
    $user = Auth::user();
    $isDinsos = $user && $user->isAdminDinsos();
    $appName = \App\Models\SystemSetting::get('app_name', 'SENTRA');
    $appLogo = \App\Models\SystemSetting::get('app_logo');
    $instansiLabel = $isDinsos ? 'Dinas Sosial Nganjuk' : 'UPTD PPA';

    // Cek hak akses modul secara dinamis (memakai cache per request di Akun::permissionNames())
    $canDinsosDashboard = $user && $user->hasPermission('dinsos.dashboard.view');
    $canDinsosLaporan = $user && $user->hasPermission('laporan.view_dinsos');
    $canPpaLaporan = $user && $user->hasPermission('laporan.view_ppa');
    $canRekapan = $user && $user->hasPermission('rekapan.export');
    $canChat = ! $isDinsos && $user && $user->hasPermission('chat.manage');

    // Badge chat belum dibaca (target AJAX memakai id yang sama).
    // Admin Dinsos atau akun tanpa izin chat.manage tidak menjalankan query ini.
    $unreadChat = ! $canChat
        ? 0
        : \App\Models\ChatMobile::where('receiver_id', Auth::id())
            ->where('is_read', 0)
            ->count();
@endphp

<div class="quixnav">
    <div class="sidebar-mobile-header">
        <div class="sidebar-mobile-brand">
            @if ($appLogo)
                <img src="{{ asset($appLogo) }}" alt="Logo {{ $instansiLabel }}">
            @else
                <img src="{{ asset('admin/assets_2/images/logo_nganjuk.png') }}" alt="Logo {{ $instansiLabel }}">
            @endif
            <div class="sidebar-mobile-brand-text">
                <strong>{{ $appName }}</strong>
                <span>{{ $instansiLabel }}</span>
            </div>
        </div>
        <button type="button" class="sidebar-mobile-close" aria-label="Tutup menu sidebar" title="Tutup menu">
            <i class="fa fa-times" aria-hidden="true"></i>
        </button>
    </div>
    <div class="quixnav-scroll">
        <ul class="metismenu" id="menu">
            @if ($isDinsos)
                @php
                    $layananAktif = request()->routeIs('dinsos.layanan') ? (string) request()->route('layanan') : null;
                    $laporanAktif = request()->routeIs('dinsos.laporan.*') || request()->routeIs('dinsos.layanan');
                @endphp

                {{-- SEKSI: MENU UTAMA --}}
                <li class="sidebar-section-label">Menu Utama</li>

                @if ($canDinsosDashboard)
                    <li class="{{ request()->routeIs('dinsos.dashboard') ? 'mm-active' : '' }}">
                        <a href="{{ route('dinsos.dashboard') }}" wire:navigate aria-expanded="false" title="Dashboard">
                            <i class="fa fa-gauge-high"></i>
                            <span class="nav-text">Dashboard</span>
                        </a>
                    </li>
                @endif

                @if ($canDinsosLaporan)
                    <li class="{{ $laporanAktif ? 'mm-active' : '' }}">
                        <a class="has-arrow" href="javascript:void()" title="Laporan PJSRK"
                            aria-expanded="{{ $laporanAktif ? 'true' : 'false' }}">
                            <i class="fa fa-file-shield"></i>
                            <span class="nav-text">Laporan PJSRK</span>
                        </a>
                        <ul aria-expanded="{{ $laporanAktif ? 'true' : 'false' }}" class="{{ $laporanAktif ? 'in' : '' }}">
                            <li>
                                <a href="{{ route('dinsos.laporan.index') }}" wire:navigate
                                    class="{{ request()->routeIs('dinsos.laporan.index') ? 'mm-active' : '' }}">
                                    Semua Laporan
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('dinsos.layanan', 'rehabilitasi-sosial') }}" wire:navigate
                                    class="{{ $layananAktif === 'rehabilitasi-sosial' ? 'mm-active' : '' }}">
                                    Rehabilitasi Sosial
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('dinsos.layanan', 'pengaduan-bencana') }}" wire:navigate
                                    class="{{ $layananAktif === 'pengaduan-bencana' ? 'mm-active' : '' }}">
                                    Pengaduan Bencana
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('dinsos.layanan', 'permasalahan-sosial') }}" wire:navigate
                                    class="{{ $layananAktif === 'permasalahan-sosial' ? 'mm-active' : '' }}">
                                    Permasalahan Sosial
                                </a>
                            </li>
                        </ul>
                    </li>

                    {{-- Halaman terpisah untuk form ringkas "Laporan Cepat" PJSRK
                         (rehabilitasi/bencana/permasalahan sosial) dari mobile.
                         Bukan submenu Laporan PJSRK karena isinya tanpa detail_pjsrk. --}}
                    <li class="{{ request()->routeIs('dinsos.laporan_cepat*') ? 'mm-active' : '' }}">
                        <a href="{{ route('dinsos.laporan_cepat') }}" wire:navigate aria-expanded="false" title="Laporan Cepat">
                            <i class="fa fa-bolt"></i>
                            <span class="nav-text">Laporan Cepat</span>
                        </a>
                    </li>
                @endif
            @else
                {{-- SEKSI: MENU UTAMA (Admin PPA) --}}
                <li class="sidebar-section-label">Menu Utama</li>

                <li class="{{ request()->routeIs('dashboard') ? 'mm-active' : '' }}">
                    <a href="{{ route('dashboard') }}" wire:navigate aria-expanded="false" title="Dashboard">
                        <i class="fa fa-gauge-high"></i>
                        <span class="nav-text">Dashboard</span>
                    </a>
                </li>

                @php
                    $laporanAktif = request()->routeIs('laporan_proses') || request()->routeIs('selesai') ||
                        request()->routeIs('laporan.show') || request()->routeIs('laporan.edit');
                @endphp

                @if ($canPpaLaporan)
                    <li class="{{ $laporanAktif ? 'mm-active' : '' }}">
                        <a class="has-arrow" href="javascript:void()" title="Laporan"
                            aria-expanded="{{ $laporanAktif ? 'true' : 'false' }}">
                            <i class="fa fa-clipboard-list"></i>
                            <span class="nav-text">Laporan</span>
                        </a>
                        <ul aria-expanded="{{ $laporanAktif ? 'true' : 'false' }}" class="{{ $laporanAktif ? 'in' : '' }}">
                            <li>
                                <a href="{{ route('laporan_proses') }}" wire:navigate
                                    class="{{ request()->routeIs('laporan_proses') ? 'mm-active' : '' }}">
                                    Diproses
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('selesai') }}" wire:navigate
                                    class="{{ request()->routeIs('selesai') ? 'mm-active' : '' }}">
                                    Selesai
                                </a>
                            </li>
                        </ul>
                    </li>

                    {{-- Menu terpisah (bukan submenu Laporan) khusus laporan dari
                         fitur Laporan Cepat mobile; hanya tampil untuk Admin PPA. --}}
                    <li class="{{ request()->routeIs('laporan_cepat*') ? 'mm-active' : '' }}">
                        <a href="{{ route('laporan_cepat') }}" wire:navigate aria-expanded="false" title="Laporan Cepat">
                            <i class="fa fa-bolt"></i>
                            <span class="nav-text">Laporan Cepat</span>
                        </a>
                    </li>
                @endif
            @endif

            {{-- SEKSI: LAYANAN (tampil bila minimal satu menu layanan diizinkan) --}}
            @if ($canRekapan || $canChat)
                <li class="sidebar-section-label">Layanan</li>

                @if ($canRekapan)
                    <li class="{{ request()->routeIs('rekapan') ? 'mm-active' : '' }}">
                        <a href="{{ route('rekapan') }}" wire:navigate aria-expanded="false" title="Rekapan">
                            <i class="fa fa-folder-open"></i>
                            <span class="nav-text">Rekapan</span>
                        </a>
                    </li>
                @endif

                {{-- Chat konsultasi hanya untuk Admin PPA dengan izin chat.manage. --}}
                @if ($canChat)
                    <li class="{{ request()->routeIs('chat.*') ? 'mm-active' : '' }}">
                        <a href="{{ route('chat.index') }}" wire:navigate aria-expanded="false" title="Chat">
                            <i class="fa fa-comments"></i>
                            <span class="nav-text">Chat</span>
                            {{-- ID dipertahankan: diperbarui oleh polling halaman chat --}}
                            <span class="badge badge-chat" id="sidebar-chat-badge"
                                style="{{ $unreadChat > 0 ? '' : 'display: none;' }}">{{ $unreadChat > 0 ? $unreadChat : '' }}</span>
                        </a>
                    </li>
                @endif
            @endif
        </ul>
    </div>
    <div class="sidebar-footer">
        <div class="sidebar-unit-card">
            <div class="sidebar-unit-meta">
                <span class="sidebar-unit-title">{{ $isDinsos ? 'Panel Dinas Sosial' : 'Panel UPTD PPA' }}</span>
                <span class="sidebar-unit-sub">Kabupaten Nganjuk</span>
            </div>
        </div>
    </div>
</div>
