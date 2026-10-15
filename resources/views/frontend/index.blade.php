@extends ('frontend.template')

@section('content')

    @php
        $screenshots = setting_json('mobile_screenshots');
        $appFeatures = setting_json('mobile_features');
        $faqs = setting_json('faq_items');
        $footerLinks = setting_json('footer_links');
        $footerServices = setting_json('footer_services');
    @endphp

    <div class="index-page">

        <header id="header" class="header d-flex align-items-center fixed-top">
            <div class="container-fluid container-xl position-relative d-flex align-items-center justify-content-between gap-2">

                <a href="{{ url('/') }}" class="logo d-flex align-items-center me-auto me-xl-0">
                    @if ($appLogo = \App\Models\SystemSetting::get('app_logo'))
                        <img src="{{ asset($appLogo) }}" alt="Logo" class="header-logo-img">
                    @endif
                    <h1 class="sitename">{{ \App\Models\SystemSetting::get('app_name', 'SENTRA') }}</h1>
                </a>

                <nav id="navmenu" class="navmenu" aria-label="Navigasi utama">
                    <div class="mobile-nav-backdrop" data-mobile-nav-close aria-hidden="true"></div>
                    <div class="navmenu-panel">
                        <div class="mobile-nav-header d-xl-none">
                            <span class="mobile-nav-brand">{{ \App\Models\SystemSetting::get('app_name', 'SENTRA') }}</span>
                            <button type="button" class="mobile-nav-close" data-mobile-nav-close aria-label="Tutup menu">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>
                        <ul>
                            <li><a href="#hero" class="active">{{ setting('nav_label_home') }}</a></li>
                            <li><a href="#about">{{ setting('nav_label_about') }}</a></li>
                            <li><a href="#swipper">{{ setting('nav_label_app') }}</a></li>
                            <li><a href="#faq">{{ setting('nav_label_faq') }}</a></li>
                            <li><a href="#information">{{ setting('nav_label_info') }}</a></li>
                            <li><a href="#contact">{{ setting('nav_label_contact') }}</a></li>
                            {{-- <li><a href="#team">Team</a></li> --}}
                            <li class="d-xl-none mobile-nav-admin-item">
                                <a href="{{ route('login') }}" class="mobile-nav-admin-link">
                                    <span><i class="bi bi-box-arrow-in-right me-2"></i>{{ setting('nav_label_admin') }}</span>
                                </a>
                            </li>
                        </ul>
                    </div>
                </nav>

                <div class="header-actions d-flex align-items-center gap-2">
                    <a href="{{ route('login') }}" class="btn btn-success header-admin-btn">
                        <i class="bi bi-box-arrow-in-right me-1"></i>
                        <span>{{ setting('nav_label_admin') }}</span>
                    </a>
                    <button type="button" class="mobile-nav-toggle d-xl-none" aria-label="Buka menu navigasi" aria-expanded="false" aria-controls="navmenu">
                        <i class="bi bi-list" aria-hidden="true"></i>
                    </button>
                </div>

            </div>
        </header>

        <!-- Hero Section -->
        <section id="hero" class="hero section dark-background2">
            <img src="{{ setting_image('hero_background') }}" alt="" class="hero-bg">

            <div class="container hero-inner d-flex flex-column align-items-center justify-content-center text-center">
                @if ($appLogo = \App\Models\SystemSetting::get('app_logo'))
                    <img src="{{ asset($appLogo) }}" class="img-fluid animated mb-3 mb-md-4 hero-logo"
                        alt="Logo">
                @else
                    <img src="{{ asset('landingpage/assets/img/logo_nganjuk.png') }}" class="img-fluid animated mb-3 mb-md-4 hero-logo"
                        alt="">
                @endif

                <h1 class="text-white"><span>{{ \App\Models\SystemSetting::get('instansi_name', 'Dinas Sosial Pemberdayaan Perempuan dan Perlindungan Anak') }}</span></h1>
                <p>{{ \App\Models\SystemSetting::get('app_description', 'Pusat informasi dan layanan digital untuk mewujudkan perlindungan dan pemberdayaan yang berkeadilan.') }}</p>
            </div>

            <svg class="hero-waves" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink"
                viewBox="0 24 150 28 " preserveAspectRatio="none">
                <defs>
                    <path id="wave-path" d="M-160 44c30 0 58-18 88-18s 58 18 88 18 58-18 88-18 58 18 88 18 v44h-352z">
                    </path>
                </defs>
                <g class="wave1">
                    <use xlink:href="#wave-path" x="50" y="3"></use>
                </g>
                <g class="wave2">
                    <use xlink:href="#wave-path" x="50" y="0"></use>
                </g>
                <g class="wave3">
                    <use xlink:href="#wave-path" x="50" y="9"></use>
                </g>
            </svg>

        </section><!-- /Hero Section -->

        <!-- About Section -->
        <section id="about" class="about section">

            <!-- Section Title -->
            <div class="container section-title text-center" data-aos="fade-down" data-aos-duration="800">
                <h2 class="section-main-title">{{ setting('about_title') }}</h2>
                <p class="section-description">{{ setting('about_subtitle') }}</p>
            </div><!-- End Section Title -->

            <div class="container">
                <div class="row gy-4 align-items-center features-item px-xl-5">
                    <div class="col-lg-5 d-flex align-items-center justify-content-center" data-aos="zoom-in" data-aos-delay="200">
                        <img src="{{ setting_image('about_image') }}" class="img-fluid about-illustration" alt="">
                    </div>
                    <div class="col-lg-7 about-text-col" data-aos="fade-left" data-aos-delay="300">
                        <p data-aos="fade-up" data-aos-delay="400">
                            {{ setting('about_paragraph_1') }}
                        </p>
                        <ul class="about-list" data-aos="fade-up" data-aos-delay="500">
                            <li><i class="bi bi-check2-circle"></i><span>{{ setting('about_bullet_1') }}</span></li>
                            <li><i class="bi bi-check2-circle"></i><span>{{ setting('about_bullet_2') }}</span></li>
                            <li><i class="bi bi-check2-circle"></i><span>{{ setting('about_bullet_3') }}</span></li>
                        </ul>
                        <p data-aos="fade-up" data-aos-delay="600">
                            {{ setting('about_paragraph_2') }}
                        </p>
                        <p data-aos="fade-up" data-aos-delay="700"> {{ setting('about_closing') }} </p>
                        <p class="fst-italic" data-aos="fade-up" data-aos-delay="750">{{ setting('about_signature') }}</p>
                    </div>
                </div>
            </div>

        </section><!-- /About Section -->

        <section id="swipper" class="fitur-section">
            <div class="container">
                <div class="row align-items-center">
                    <div class="container section-title text-center" data-aos="fade-up" data-aos-delay="100">
                        <h2 class="section-main-title">{{ setting('mobile_title') }}</h2>
                        <p class="section-description">{{ setting('mobile_subtitle') }}</p>
                    </div>
                    <!-- Kolom kiri: Swiper 3D -->
                    <div class="col-lg-6">
                        <div class="swiper-container-wrapper">
                            <div class="swiper my-swiper-3d">
                                <div class="swiper-wrapper">
                                    @foreach ($screenshots as $screenshot)
                                        @php
                                            $shotSrc = ltrim((string) ($screenshot['src'] ?? ''), '/');
                                            $shotFull = public_path($shotSrc);
                                            $shotVer = ($shotSrc !== '' && file_exists($shotFull)) ? ('?v=' . filemtime($shotFull)) : '';
                                        @endphp
                                        <div class="swiper-slide">
                                            <div class="phone-mockup">
                                                <img src="{{ asset($shotSrc) }}{{ $shotVer }}"
                                                    alt="{{ $screenshot['alt'] ?? '' }}" class="app-screenshot">

                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <!-- Pagination -->
                                <div class="swiper-pagination"></div>
                                <!-- Navigation -->
                                <div class="swiper-button-next">
                                    <i class="fas fa-chevron-right"></i>
                                </div>
                                <div class="swiper-button-prev">
                                    <i class="fas fa-chevron-left"></i>
                                </div>
                            </div>

                            <!-- Decorative elements -->
                            <div class="floating-element element-1"></div>
                            <div class="floating-element element-2"></div>
                            <div class="floating-element element-3"></div>
                        </div>
                    </div>

                    <!-- Kolom kanan: Deskripsi -->
                    <div class="col-lg-6">
                        <div class="content-wrapper">
                            <h2>
                                <span class="highlight">{{ setting('mobile_app_name') }}</span>
                            </h2>
                            <p class="section-description">
                                "{{ setting('mobile_description') }}"
                            </p>

                            <div class="features-list">
                                @foreach ($appFeatures as $feature)
                                    <div class="feature-item">
                                        <div class="feature-icon">
                                            <i class="{{ $feature['icon'] ?? '' }}"></i>
                                        </div>
                                        <div class="feature-text">
                                            <h4>{{ $feature['title'] ?? '' }}</h4>
                                            <p>{{ $feature['desc'] ?? '' }}</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="download-section">
                                <p class="download-text">{{ setting('mobile_download_text') }}</p>
                                <a href="{{ setting('playstore_url') }}" target="_blank"
                                    class="download-btn">
                                    <img src="landingpage/assets/img/playstore.png" alt="Download di Play Store"
                                        class="playstore-img">
                                    <div class="btn-overlay">
                                        <i class="fab fa-google-play"></i>
                                        <span>{{ setting('playstore_label') }}</span>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Faq Section -->
        <section id="faq" class="faq section">

            <div class="container">

                <div class="row gy-4 justify-content-center">

                    <div class="col-lg-8 col-md-10 mx-auto d-flex flex-column justify-content-center">

                        <div class="section-title text-center" data-aos="fade-up" data-aos-delay="100">
                            <h2 class="section-main-title">{{ setting('faq_title') }}</h2>
                            <p class="section-description">{{ setting('faq_subtitle') }}</p>
                        </div>

                        <div class="faq-container" data-aos="fade-up" data-aos-delay="200">

                            @foreach ($faqs as $faq)
                                <div class="faq-item">
                                    <i class="faq-icon bi bi-question-circle"></i>
                                    <h3>{{ $faq['question'] ?? '' }}</h3>
                                    <div class="faq-content">
                                        <p> {{ $faq['answer'] ?? '' }}
                                        </p>
                                    </div>
                                    <i class="faq-toggle bi bi-chevron-right"></i>
                                </div><!-- End Faq item-->
                            @endforeach

                        </div>

                    </div>

                </div>

            </div>

        </section><!-- /Faq Section -->

        <section id="information" class="fitur-section">
            <div class="container">
                <!-- Section Title -->
                <div class="section-title text-center" data-aos="fade-up" data-aos-delay="100">
                    <h2 class="section-main-title">{{ setting('information_title') }}</h2>
                    <p class="section-description">{{ setting('information_subtitle') }}</p>
                </div>

                <div class="row g-4 justify-content-center">
                    @if (isset($informasiList) && $informasiList->count() > 0)
                        @foreach ($informasiList as $index => $informasi)
                            <div class="col-12 col-md-6 col-lg-4 mb-2 mb-md-4">
                                <div class="card h-100 shadow-sm border-0 rounded-4 hover-shadow">

                                    <!-- Gambar dengan error handling yang lebih baik -->
                                    @if (!empty($informasi->gambar))
                                        @php
                                            $imagePath = public_path('uploads/informasi/' . $informasi->gambar);
                                            $imageExists = file_exists($imagePath);
                                        @endphp

                                        @if ($imageExists)
                                            <img src="{{ asset('uploads/informasi/' . $informasi->gambar) }}"
                                                class="card-img-top" alt="{{ $informasi->judul }}"
                                                style="height: 200px; object-fit: cover;" loading="lazy">
                                        @else
                                            <div class="card-img-top d-flex align-items-center justify-content-center bg-light"
                                                style="height: 200px;">
                                                <div class="text-center text-muted">
                                                    <i class="bi bi-image" style="font-size: 3rem;"></i>
                                                    <p class="mt-2 mb-0 small">Gambar tidak ditemukan</p>
                                                </div>
                                            </div>
                                        @endif
                                    @else
                                        <div class="card-img-top d-flex align-items-center justify-content-center bg-light"
                                            style="height: 200px;">
                                            <div class="text-center text-muted">
                                                <i class="bi bi-image" style="font-size: 3rem;"></i>
                                                <p class="mt-2 mb-0 small">Tidak ada gambar</p>
                                            </div>
                                        </div>
                                    @endif

                                    <div class="card-body d-flex flex-column">
                                        <h5 class="card-title fw-semibold description-title">
                                            {{ $informasi->judul ?? 'Judul tidak tersedia' }}
                                        </h5>
                                        <p class="card-text text-muted">
                                            {{ \Illuminate\Support\Str::limit(strip_tags($informasi->deskripsi ?? ''), 100, '...') }}
                                        </p>

                                        <div class="mt-auto d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2">
                                            <small class="badge bg-light text-dark">
                                                {{ $informasi->created_at ? $informasi->created_at->diffForHumans() : 'Tanggal tidak tersedia' }}
                                            </small>
                                            <button type="button"
                                                class="btn btn-outline-success btn-sm btn-modal-trigger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#infoModal{{ $informasi->id_informasi ?? $index }}"
                                                data-info-id="{{ $informasi->id_informasi ?? $index }}">
                                                <i class="bi bi-eye me-1"></i>Baca Selengkapnya
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <!-- Jika tidak ada data informasi -->
                        <div class="col-12">
                            <div class="text-center py-5">
                                <div class="mb-4">
                                    <i class="bi bi-info-circle text-muted" style="font-size: 4rem;"></i>
                                </div>
                                <h4 class="text-muted">{{ setting('information_empty_title') }}</h4>
                                <p class="text-muted mb-0">{{ setting('information_empty_text') }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        <!-- Modal untuk Informasi dengan Error Handling -->
        @if (isset($informasiList) && $informasiList->count() > 0)
            @foreach ($informasiList as $index => $informasi)
                <div class="modal fade" id="infoModal{{ $informasi->id_informasi ?? $index }}" tabindex="-1"
                    aria-labelledby="infoModalLabel{{ $informasi->id_informasi ?? $index }}" aria-hidden="true"
                    data-bs-backdrop="true" data-bs-keyboard="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                        <div class="modal-content">

                            <!-- Modal Header -->
                            <div class="modal-header border-bottom">
                                <h5 class="modal-title fw-bold"
                                    id="infoModalLabel{{ $informasi->id_informasi ?? $index }}">
                                    <i class="bi bi-info-circle text-primary me-2"></i>
                                    {{ $informasi->judul ?? 'Informasi' }}
                                </h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"
                                    aria-label="Close"></button>
                            </div>

                            <!-- Modal Body -->
                            <div class="modal-body">
                                <!-- Gambar -->
                                @if (!empty($informasi->gambar))
                                    @php
                                        $imagePath = public_path('uploads/informasi/' . $informasi->gambar);
                                        $imageExists = file_exists($imagePath);
                                    @endphp

                                    @if ($imageExists)
                                        <div class="text-center mb-4">
                                            <img src="{{ asset('uploads/informasi/' . $informasi->gambar) }}"
                                                class="img-fluid rounded shadow-sm" alt="{{ $informasi->judul }}"
                                                style="max-height: 400px; width: auto;" loading="lazy">
                                        </div>
                                    @endif
                                @endif

                                <!-- Meta Information -->
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-4 text-muted small border-bottom pb-3">
                                    <span class="badge bg-success">
                                        <i class="bi bi-megaphone me-1"></i>Informasi
                                    </span>
                                    @if ($informasi->created_at)
                                        <span>
                                            <i class="bi bi-clock me-1"></i>{{ $informasi->created_at->diffForHumans() }}
                                        </span>
                                        <span>
                                            <i
                                                class="bi bi-calendar me-1"></i>{{ $informasi->created_at->format('d F Y') }}
                                        </span>
                                    @endif
                                </div>

                                <!-- Content -->
                                <div class="content-text" style="line-height: 1.7;">
                                    @if (!empty($informasi->deskripsi))
                                        {!! nl2br(e($informasi->deskripsi)) !!}
                                    @else
                                        <p class="text-muted fst-italic">Deskripsi tidak tersedia.</p>
                                    @endif
                                </div>
                            </div>

                            <!-- Modal Footer -->
                            <div class="modal-footer border-top">
                                <button type="button" class="btn btn-success" data-bs-dismiss="modal">
                                    <i class="bi bi-check-circle me-1"></i>Tutup
                                </button>
                            </div>

                        </div>
                    </div>
                </div>
            @endforeach
        @endif


        <!-- Contact Section -->
        <section id="contact" class="contact section">

            <!-- Section Title -->
            <div class="container section-title text-center" data-aos="fade-up">
                <h2 class="section-main-title">{{ setting('contact_title') }}</h2>
                <p class="section-description">{{ setting('contact_subtitle_prefix') }} {{ setting('instansi_name', 'Dinas Sosial Pemberdayaan Perempuan dan Perlindungan Anak') }}</p>
            </div><!-- End Section Title -->

            <div class="container" data-aos="fade" data-aos-delay="100">

                <div class="info-wrapper grid-layout">

                    <div class="info-item text-center" data-aos="fade-up" data-aos-delay="200">
                        <i class="bi bi-geo-alt"></i>
                        <div>
                            <h3>{{ setting('contact_label_address') }}</h3>
                            <p>{{ setting('office_address', 'Jl Supriyadi No 7, Kauman, Mangundikaran, Mangun Dikaran, Kec. Nganjuk, Kabupaten Nganjuk, Jawa Timur 64412') }}</p>
                        </div>
                    </div><!-- End Info Item -->

                    <div class="info-item text-center" data-aos="fade-up" data-aos-delay="300">
                        <i class="bi bi-telephone"></i>
                        <div>
                            <h3>{{ setting('contact_label_hotline') }}</h3>
                            <p>{{ setting('hotline_number', '(0358) 3550722') }}</p>
                            @if ($emergencyCall = setting('emergency_call'))
                                <p class="mt-2 mb-0">
                                    <span class="d-inline-flex align-items-center justify-content-center gap-1 px-2 py-1 rounded-pill text-danger fw-bold"
                                        style="font-size: 13px; background: rgba(220, 53, 69, 0.08);">
                                        <i class="bi bi-exclamation-octagon" style="font-size: 14px; line-height: 1;"></i>
                                        <span>Darurat: {{ $emergencyCall }}</span>
                                    </span>
                                </p>
                            @endif
                        </div>
                    </div><!-- End Info Item -->

                    <div class="info-item text-center" data-aos="fade-up" data-aos-delay="300">
                        <i class="bi bi-envelope"></i>
                        <div>
                            <h3>{{ setting('contact_label_email') }}</h3>
                            <p>{{ setting('office_email', 'dinsospppa@nganjukkab.go.id') }}</p>
                        </div>
                    </div><!-- End Info Item -->

                    <div class="info-item text-center" data-aos="fade-up" data-aos-delay="300">
                        <i class="bi bi-clock"></i>
                        <div>
                            <h3>{{ setting('contact_label_hours') }}</h3>
                            <p>{{ setting('office_hours_day') }}</p>
                            <p>{{ setting('office_hours_time') }}</p>
                        </div>
                    </div><!-- End Info Item -->
                </div>
            </div>

            <div class="container-fluid mt-5">

                <div class="container my-4" style="max-width: 800px;">
                    <div class="responsive-map">
                        <iframe
                            src="{{ setting('maps_embed_url') }}"
                            width="100%" height="300" style="border:0;" allowfullscreen="" loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade">
                        </iframe>
                    </div>
                </div>
            </div>
        </section><!-- /Contact Section -->

        <footer id="footer" class="footer dark-background">

            <div class="container footer-top">
                <div class="row gy-4">
                    <div class="col-lg-4 col-md-6 footer-about">
                        <a href="{{ url('/') }}" class="logo d-flex align-items-center">
                            @if ($appLogo = \App\Models\SystemSetting::get('app_logo'))
                                <img src="{{ asset($appLogo) }}" alt="Logo" style="max-height: 35px; margin-right: 10px; border-radius: 4px;">
                            @endif
                            <span class="sitename">{{ \App\Models\SystemSetting::get('app_name', 'SENTRA') }}</span>
                        </a>
                        <p>{{ setting('footer_about_text') ?: setting('app_description', 'Sistem Entitas Pelaporan dan Respons Tanggap Aksi') }}</p>
                    </div>

                    <div class="col-lg-2 col-md-3 footer-links">
                        <h4>{{ setting('footer_links_title') }}</h4>
                        <ul>
                            @foreach ($footerLinks as $link)
                                <li><a href="{{ $link['href'] ?? '#' }}" class="{{ $loop->first ? 'active' : '' }}">{{ $link['label'] ?? '' }}</a></li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="col-lg-2 col-md-3 footer-links">
                        <h4>{{ setting('footer_services_title') }}</h4>
                        <ul>
                            @foreach ($footerServices as $service)
                                <li><a href="{{ $service['href'] ?? '#' }}">{{ $service['label'] ?? '' }}</a></li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="col-lg-4 col-md-12 footer-newsletter">
                        <h4>{{ setting('footer_social_title') }}</h4>
                        <p>{{ setting('footer_social_text') }}</p>
                        <div class="social-links d-flex">
                            @if ($instagramUrl = setting('instagram_url'))
                                <a href="{{ $instagramUrl }}" target="_blank" class="mx-2"><i
                                        class="bi bi-instagram"></i></a>
                            @endif
                            @if ($tiktokUrl = setting('tiktok_url'))
                                <a href="{{ $tiktokUrl }}" target="_blank" class="mx-2"><i
                                        class="bi bi-tiktok"></i></a>
                            @endif
                        </div>

                    </div>
                </div>

                <div class="container copyright text-center mt-4">
                    <p>{{ setting('footer_copyright', '© Copyright SENTRA All Rights Reserved') }}</p>
                    <div class="credits">
                    </div>
                </div>

        </footer>

    </div>
@endsection
