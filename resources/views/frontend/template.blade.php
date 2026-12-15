<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport">
    <title>{{ \App\Models\SystemSetting::get('app_name', 'SENTRA') }} - {{ \App\Models\SystemSetting::get('instansi_name', 'Dinas Sosial Nganjuk') }}</title>
    <meta name="description"
        content="{{ \App\Models\SystemSetting::get('app_description', 'Website resmi Dinas Sosial Nganjuk Kabupaten Nganjuk. Informasi layanan, pengaduan, dan edukasi sosial.') }}">
    <meta name="keywords" content="Dinas Sosial, PPPA, Kabupaten Nganjuk, perlindungan anak, pemberdayaan perempuan">

    <!-- Favicons -->
    @if ($appLogo = \App\Models\SystemSetting::get('app_logo'))
        <link href="{{ asset($appLogo) }}" rel="icon">
        <link href="{{ asset($appLogo) }}" rel="apple-touch-icon">
    @else
        <link href="{{ asset('landingpage/assets/img/logo-sentra.png') }}" rel="icon">
        <link href="{{ asset('landingpage/assets/img/logo-sentra.png') }}" rel="apple-touch-icon">
    @endif

    <!-- Fonts -->
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&family=Raleway:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap"
        rel="stylesheet">
    <link
        href="https://fonts.googleapis.com/css2?family=Merriweather:ital,opsz,wght@0,18..144,300..900;1,18..144,300..900&family=Roboto:ital,wght@0,100..900;1,100..900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">

    <!-- Vendor CSS Files -->
    <link href="{{ asset('landingpage/assets/vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('landingpage/assets/vendor/bootstrap-icons/bootstrap-icons.css') }}" rel="stylesheet">
    <link href="{{ asset('landingpage/assets/vendor/aos/aos.css') }}" rel="stylesheet">
    <link href="{{ asset('landingpage/assets/vendor/glightbox/css/glightbox.min.css') }}" rel="stylesheet">
    <link href="{{ asset('landingpage/assets/vendor/swiper/swiper-bundle.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" />

    <!-- Main CSS File -->
    <link href="{{ asset('landingpage/assets/css/main.css') }}?v={{ filemtime(public_path('landingpage/assets/css/main.css')) }}" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">

</head>

<body>

    <main class="main">
        @yield ('content')
    </main>

    <a href="#header" class="back-to-top d-flex align-items-center justify-content-center"><i
            class="bi bi-arrow-up-short"></i></a>

    <!-- Scroll Top -->
    <a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i
            class="bi bi-arrow-up-short"></i></a>

    <!-- Preloader -->
    <div id="preloader"></div>

    <!-- Vendor JS Files -->
    <script src="{{ asset('landingpage/assets/vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('landingpage/assets/vendor/aos/aos.js') }}"></script>
    <script src="{{ asset('landingpage/assets/vendor/glightbox/js/glightbox.min.js') }}"></script>
    <script src="{{ asset('landingpage/assets/vendor/purecounter/purecounter_vanilla.js') }}"></script>
    <script src="{{ asset('landingpage/assets/vendor/swiper/swiper-bundle.min.js') }}"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>

    <!-- Main JS File -->
    <script src="{{ asset('landingpage/assets/js/main.js') }}?v={{ filemtime(public_path('landingpage/assets/js/main.js')) }}"></script>

    <script>
document.addEventListener("DOMContentLoaded", function() {
  const swiperEl = document.querySelector(".my-swiper-3d");
  if (swiperEl && typeof Swiper !== "undefined") {
    const syncSlideOpacity = (swiper) => {
      if (!swiper || !swiper.slides) return;
      const isDesktop = window.innerWidth >= 992;
      for (let i = 0; i < swiper.slides.length; i++) {
        const slide = swiper.slides[i];
        const abs = Math.abs(slide.progress || 0);
        let opacity = 1;

        if (isDesktop) {
          if (abs <= 1) {
            opacity = 1 - abs * 0.18;
          } else if (abs < 1.45) {
            opacity = 0.82 * (1 - (abs - 1) / 0.45);
          } else {
            opacity = 0;
          }
        } else {
          opacity = Math.max(0, 1 - abs * 0.65);
        }

        const clamped = Math.max(0, Math.min(1, opacity));
        slide.style.opacity = clamped.toFixed(3);
        slide.style.pointerEvents = clamped > 0.15 ? 'auto' : 'none';
      }
    };

    const fiturSwiper = new Swiper(".my-swiper-3d", {
      effect: "coverflow",
      grabCursor: true,
      centeredSlides: true,
      slidesPerView: 1,
      loop: true,
      loopAdditionalSlides: 2,
      watchSlidesProgress: true,
      slideToClickedSlide: true,
      coverflowEffect: {
        rotate: 15,
        stretch: 0,
        depth: 180,
        modifier: 1,
        slideShadows: false,
        scale: 0.94
      },
      autoplay: {
        delay: 4200,
        disableOnInteraction: false,
        pauseOnMouseEnter: true
      },
      speed: 750,
      pagination: {
        el: ".my-swiper-3d .swiper-pagination",
        clickable: true,
        dynamicBullets: true
      },
      navigation: {
        nextEl: ".my-swiper-3d .swiper-button-next",
        prevEl: ".my-swiper-3d .swiper-button-prev"
      },
      breakpoints: {
        320: {
          slidesPerView: 1,
          coverflowEffect: {
            rotate: 0,
            stretch: 0,
            depth: 100,
            modifier: 1,
            scale: 0.95
          }
        },
        768: {
          slidesPerView: 1,
          coverflowEffect: {
            rotate: 12,
            stretch: 20,
            depth: 180,
            modifier: 1.1,
            scale: 0.96
          }
        },
        992: {
          slidesPerView: "auto",
          coverflowEffect: {
            rotate: 14,
            stretch: 178,
            depth: 170,
            modifier: 1,
            scale: 0.84
          }
        }
      },
      on: {
        init: function() {
          syncSlideOpacity(this);
        },
        progress: function() {
          syncSlideOpacity(this);
        },
        setTranslate: function() {
          syncSlideOpacity(this);
        },
        setTransition: function(swiper, duration) {
          const easing = 'cubic-bezier(0.22, 1, 0.36, 1)';
          if (swiper.wrapperEl) {
            swiper.wrapperEl.style.transitionTimingFunction = easing;
          }
          for (let i = 0; i < swiper.slides.length; i++) {
            swiper.slides[i].style.transitionDuration = duration + 'ms';
            swiper.slides[i].style.transitionTimingFunction = easing;
          }
        },
        slideChange: function() {
          syncSlideOpacity(this);
          this.slides.forEach((slide, index) => {
            const overlay = slide.querySelector('.feature-overlay');
            if (overlay) {
              overlay.style.transform = index === this.activeIndex ? 'translateY(0)' : 'translateY(100%)';
            }
          });
        },
        resize: function() {
          this.update();
          syncSlideOpacity(this);
        }
      }
    });

    swiperEl.addEventListener('mouseenter', () => {
      if (fiturSwiper.autoplay) fiturSwiper.autoplay.stop();
    });
    swiperEl.addEventListener('mouseleave', () => {
      if (fiturSwiper.autoplay) fiturSwiper.autoplay.start();
    });

    document.addEventListener('visibilitychange', () => {
      if (!fiturSwiper.autoplay) return;
      if (document.hidden) {
        fiturSwiper.autoplay.stop();
      } else {
        fiturSwiper.autoplay.start();
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.target && ['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName)) return;
      if (e.key === 'ArrowLeft') {
        fiturSwiper.slidePrev();
      } else if (e.key === 'ArrowRight') {
        fiturSwiper.slideNext();
      }
    });

    window.addEventListener('resize', () => {
      fiturSwiper.update();
    }, { passive: true });
  }

  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      const href = this.getAttribute('href');
      if (!href || href === '#') return;
      const target = document.querySelector(href);
      if (target) {
        e.preventDefault();
        target.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
      }
    });
  });

  if ('IntersectionObserver' in window) {
    const imageObserver = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const img = entry.target;
          img.src = img.dataset.src || img.src;
          img.classList.remove('lazy');
          imageObserver.unobserve(img);
        }
      });
    });

    document.querySelectorAll('img[data-src]').forEach(img => {
      imageObserver.observe(img);
    });
  }
});
    </script>
</body>

</html>