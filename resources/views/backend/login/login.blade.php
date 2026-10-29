<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    @php
        $appLogo = \App\Models\SystemSetting::get('app_logo');
        $appName = \App\Models\SystemSetting::get('app_name', 'SENTRA');
        $instansiName = \App\Models\SystemSetting::get('instansi_name', 'Dinas Sosial & UPTD PPA Kabupaten Nganjuk');
        $logoUrl = $appLogo ? asset($appLogo) : asset('backend/assets/img/logo-sentra.png');
    @endphp
    <link rel="apple-touch-icon" sizes="76x76" href="{{ $logoUrl }}">
    <link rel="icon" type="image/png" href="{{ $logoUrl }}">
    <title>{{ $appName }} - Login</title>

    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded:opsz,wght,FILL,GRAD@24,400,0,0" />

    <!-- CSS Files -->
    <link id="pagestyle" href="{{ asset('backend/assets/css/material-dashboard.css?v=3.2.0') }}" rel="stylesheet" />
    {{-- Kanvas ilustrasi utuh 1672x941, animasi pohon/ayunan/daun, dan kotak form login transparan. --}}
    <link href="{{ asset('backend/assets/css/login-motion.css') }}?v={{ filemtime(public_path('backend/assets/css/login-motion.css')) }}" rel="stylesheet" />
</head>

<body class="login-page">
    <main class="login-shell">
        {{-- Daun untuk layar kecil (< 992px): berada di belakang kartu form. --}}
        <div class="login-leaves-page" aria-hidden="true" data-login-leaves="page"></div>

        {{-- Lapisan 1: Kanvas Ilustrasi Full-Bleed (Desktop >= 992px)
             Seluruh elemen aset tree-sentra.png (1672x941) — langit, matahari,
             awan, burung, pohon, ayunan, semak, dan bukit — tampil utuh dan
             beranimasi halus tanpa terpotong. --}}
        @php
            $artDir = 'backend/assets/img/illustrations/login';
            $artVer = fn (string $file) => asset("$artDir/$file") . '?v=' . filemtime(public_path("$artDir/$file"));
        @endphp
        <div class="login-canvas" aria-hidden="true">
            <div class="login-hero__stage">
                <img class="login-hero__scene" src="{{ $artVer('sentra-scene.png') }}" alt="">

                {{-- Matahari utuh + aura cahaya hangat lembut --}}
                <div class="login-hero__sun-glow"></div>
                <img class="login-hero__sun" src="{{ $artVer('sentra-sun.png') }}" alt="">

                {{-- Tiga awan melayang pelan melintasi depan matahari --}}
                <img class="login-hero__cloud login-hero__cloud--1" src="{{ $artVer('sentra-cloud-1.png') }}" alt="">
                <img class="login-hero__cloud login-hero__cloud--2" src="{{ $artVer('sentra-cloud-2.png') }}" alt="">
                <img class="login-hero__cloud login-hero__cloud--3" src="{{ $artVer('sentra-cloud-3.png') }}" alt="">

                {{-- Empat burung terbang dengan fase meluncur & kepakan sayap berbeda --}}
                <div class="login-hero__bird login-hero__bird--1">
                    <img src="{{ $artVer('sentra-bird-1.png') }}" alt="">
                </div>
                <div class="login-hero__bird login-hero__bird--2">
                    <img src="{{ $artVer('sentra-bird-2.png') }}" alt="">
                </div>
                <div class="login-hero__bird login-hero__bird--3">
                    <img src="{{ $artVer('sentra-bird-3.png') }}" alt="">
                </div>
                <div class="login-hero__bird login-hero__bird--4">
                    <img src="{{ $artVer('sentra-bird-4.png') }}" alt="">
                </div>

                {{-- Pohon + ayunan (dengan buku putih) --}}
                <div class="login-hero__tree">
                    <img src="{{ $artVer('sentra-tree.png') }}" alt="">
                    <div class="login-hero__swing">
                        <img src="{{ $artVer('sentra-swing.png') }}" alt="">
                    </div>
                </div>
                {{-- Daun lahir di tepi bawah tajuk (koordinat [x%, y%] pada kanvas 1672x941). --}}
                <div class="login-hero__leaves" data-login-leaves="hero"
                    data-spawns="[[7.0,53.67],[9.87,54.2],[12.75,57.7],[15.62,58.02],[18.5,55.47],[21.37,57.81],[24.25,49.42],[27.12,40.06],[30.0,48.03],[32.87,53.13],[35.75,54.09],[38.62,56.64],[41.5,61.32],[44.37,59.19],[47.25,56.32]]"></div>
            </div>
        </div>

        {{-- Lapisan 2: Topbar Transparan (hanya tombol kembali ke beranda) --}}
        <header class="login-topbar">
            <a href="{{ route('index') }}" class="login-back-link">
                <span class="material-symbols-rounded" aria-hidden="true">arrow_back</span>
                <span>Kembali ke Beranda</span>
            </a>
        </header>

        {{-- Lapisan 3: Kotak Form Login Transparan di Sisi Kanan --}}
        <section class="login-form-layer" aria-label="Form Login {{ $appName }}">
            <div class="login-form-card">
                <div class="login-mobile-brand">
                    <img src="{{ $logoUrl }}" alt="Logo {{ $appName }}" class="login-mobile-brand__logo">
                    <p class="login-mobile-brand__name">{{ $appName }}</p>
                </div>

                <div class="login-form-header">
                    <h1 class="login-form-title">Login {{ $appName }}</h1>
                    <p class="login-form-subtitle">Portal {{ $instansiName }}</p>
                </div>

                {{-- Flash dari alur reset password ("Password berhasil direset") dan middleware role. --}}
                @if (session('message'))
                    <div class="login-alert login-alert--success" role="status">
                        {{ session('message') }}
                    </div>
                @endif

                @if (session('error'))
                    <div class="login-alert login-alert--danger" role="alert">
                        {{ session('error') }}
                    </div>
                @endif

                <form action="{{ route('login') }}" method="POST" class="login-form">
                    @csrf

                    <div class="login-field">
                        <label for="email" class="login-field__label">Email</label>
                        <div class="login-input-wrap">
                            <span class="material-symbols-rounded login-input-wrap__icon" aria-hidden="true">mail</span>
                            <input
                                type="email"
                                class="login-input"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                placeholder="nama@instansi.go.id"
                                autocomplete="email"
                                required
                                oninvalid="this.setCustomValidity('Email tidak boleh kosong')"
                                oninput="this.setCustomValidity('')">
                        </div>
                    </div>

                    <div class="login-field">
                        <div class="login-field__head">
                            <label for="passwordInput" class="login-field__label">Password</label>
                            <a href="{{ route('resetpw') }}" class="login-forgot-link">Lupa password?</a>
                        </div>
                        <div class="login-input-wrap">
                            <span class="material-symbols-rounded login-input-wrap__icon" aria-hidden="true">lock</span>
                            <input
                                type="password"
                                class="login-input login-input--password"
                                id="passwordInput"
                                name="password"
                                placeholder="Masukkan password"
                                autocomplete="current-password"
                                required
                                oninvalid="this.setCustomValidity('Password wajib diisi')"
                                oninput="this.setCustomValidity('')">
                            <button
                                type="button"
                                id="togglePasswordBtn"
                                class="login-pw-toggle"
                                aria-label="Tampilkan password"
                                aria-pressed="false"
                                title="Tampilkan password">
                                <span class="material-symbols-rounded" id="togglePasswordIcon" aria-hidden="true">visibility</span>
                            </button>
                        </div>
                    </div>

                    {{-- Tampilkan semua error validasi / autentikasi. --}}
                    @if ($errors->any())
                        <div class="login-alert login-alert--danger" role="alert">
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <button type="submit" class="login-submit-btn">Masuk</button>
                </form>
            </div>
        </section>

        <footer class="login-form-footer">
            &copy; {{ date('Y') }} {{ $appName }} &middot; {{ $instansiName }}
        </footer>
    </main>

    <script>
        (function () {
            var toggleBtn = document.getElementById('togglePasswordBtn');
            var passwordInput = document.getElementById('passwordInput');
            var toggleIcon = document.getElementById('togglePasswordIcon');

            if (!toggleBtn || !passwordInput || !toggleIcon) {
                return;
            }

            toggleBtn.addEventListener('click', function () {
                var isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                toggleIcon.textContent = isHidden ? 'visibility_off' : 'visibility';
                toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                toggleBtn.setAttribute('aria-label', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
                toggleBtn.setAttribute('title', isHidden ? 'Sembunyikan password' : 'Tampilkan password');
            });
        })();
    </script>
    {{-- Menyiapkan daun animasi (JavaScript vanilla, tanpa library). --}}
    <script src="{{ asset('backend/assets/js/login-leaves.js?v=3') }}" defer></script>
</body>

</html>
