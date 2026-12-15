<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LaporanCepatController;
use App\Http\Controllers\RekapanController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InformasiAnakController;
use App\Http\Controllers\GantiSandiController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\Superadmin\SuperadminDashboardController;
use App\Http\Controllers\Superadmin\SuperadminAkunController;
use App\Http\Controllers\Superadmin\SuperadminRoleController;
use App\Http\Controllers\Superadmin\SuperadminSettingController;
use App\Http\Controllers\Superadmin\SuperadminInformasiController;
use App\Http\Controllers\Superadmin\SuperadminProfileController;
use App\Http\Controllers\Superadmin\SuperadminAuditController;
use App\Http\Controllers\Superadmin\SuperadminSecurityController;
use App\Http\Controllers\DinsosDashboardController;
use App\Http\Controllers\DinsosLaporanController;
use App\Http\Controllers\DinsosLaporanCepatController;
use App\Http\Controllers\InstansiProfileController;

// =======================
// ROUTE GUEST (BELUM LOGIN)
// =======================
Route::middleware(['guest'])->group(function () {
    Route::get('/', [LandingPageController::class, 'index'])->name('index');

    // Login & Reset Password
    Route::get('/login', [LoginController::class, 'login'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
    Route::get('/resetpassword', [PageController::class, 'reset_pw'])->name('resetpw');
    Route::get('/resetpassword1', [PageController::class, 'otp'])->name('inputOTP');
    Route::get('/resetpassword2', [PageController::class, 'new_pw'])->name('newpassword');

    // Halaman Layanan
    Route::view('/layanan/perempuan', 'frontend.layanan.perempuan');
    Route::view('/layanan/anak', 'frontend.layanan.anak');
    Route::view('/layanan/kesejahteraan', 'frontend.layanan.kesejahteraan');
    Route::view('/layanan/edukasi', 'frontend.layanan.edukasi');
});

// =======================
// ROUTE AUTH (SETELAH LOGIN)
// =======================
Route::middleware(['auth'])->group(function () {

    // Dashboard (modul operasional admin instansi — superadmin tidak diizinkan)
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('role:admin')->name('dashboard');
    Route::get('/dashboard/stats', [DashboardController::class, 'stats'])
        ->middleware('role:admin')->name('dashboard.stats');

    // Profil pribadi Admin PPA (nama/email/no. HP, foto profil, & ganti password)
    Route::middleware('role:admin')->prefix('profil')->name('admin.profile.')->group(function () {
        Route::get('/', [InstansiProfileController::class, 'edit'])->name('edit');
        Route::put('/', [InstansiProfileController::class, 'update'])->name('update');
        Route::put('/password', [InstansiProfileController::class, 'updatePassword'])->name('password');
        Route::delete('/avatar', [InstansiProfileController::class, 'destroyAvatar'])->name('avatar.destroy');
    });

    // Laporan (modul operasional — dibatasi per instansi + penegakan izin RBAC)
Route::controller(LaporanController::class)->middleware('role:admin')->group(function () {
    Route::get('/laporan', 'proses')->middleware('permission:laporan.view_ppa,laporan.view_dinsos')->name('laporan_proses');
    Route::get('/laporan_selesai', 'laporan_selesai')->middleware('permission:laporan.view_ppa,laporan.view_dinsos')->name('selesai');
    Route::get('/laporan/{id}', 'laporan_show')->middleware('permission:laporan.view_ppa,laporan.view_dinsos')->name('laporan.show');
    Route::get('/laporan/preview/{id}', 'laporan_preview')->middleware('permission:laporan.view_ppa,laporan.view_dinsos')->name('laporan.preview');
    Route::get('/laporan/{id}/edit', 'edit')->middleware('permission:laporan.process_ppa')->name('laporan.edit');
    Route::put('/laporan/{id}', 'update')->middleware('permission:laporan.process_ppa')->name('laporan.update');
    Route::delete('/laporan/{id}', 'destroy')->middleware('permission:laporan.process_ppa')->name('laporan.destroy');
    Route::put('/laporan/proseskan/{id}', 'proseskan')->middleware('permission:laporan.process_ppa')->name('laporan.proseskan');
    Route::put('/laporan/{id}/terima', 'terima')->middleware('permission:laporan.process_ppa')->name('laporan.terima');
    Route::put('/laporan/{id}/selesai', 'selesai')->middleware('permission:laporan.process_ppa')->name('laporan.selesai');
    Route::put('/laporan/{id}/tolak', 'tolak')->middleware('permission:laporan.process_ppa')->name('laporan.tolak');
    Route::put('/laporan/{id}/rujuk', 'rujuk')->middleware('permission:laporan.rujuk_dinsos')->name('laporan.rujuk');
    Route::get('/laporan/{id}/rujukan/{rujukan}/surat', 'suratRujukan')->middleware('permission:laporan.rujuk_dinsos')->name('laporan.rujukan.surat');
    Route::post('/laporan/{id}/rujukan/{rujukan}/bukti', 'uploadBuktiRujukan')->middleware('permission:laporan.rujuk_dinsos')->name('laporan.rujukan.bukti.upload');
    Route::get('/laporan/{id}/rujukan/{rujukan}/bukti', 'lihatBuktiRujukan')->middleware('permission:laporan.rujuk_dinsos,laporan.view_ppa')->name('laporan.rujukan.bukti.show');
});

// Laporan Cepat (laporan dari fitur "Laporan Cepat" mobile — khusus Admin PPA).
// Sengaja berupa route halaman sendiri, bukan filter/tab di /laporan.
// Middleware role:admin + permission:laporan.view_ppa; Admin Dinsos
// dialihkan oleh controller, superadmin ditolak middleware.
Route::controller(LaporanCepatController::class)->middleware(['role:admin', 'permission:laporan.view_ppa,laporan.view_dinsos'])->group(function () {
    Route::get('/laporan-cepat', 'index')->name('laporan_cepat');
    Route::get('/laporan-cepat/{id}', 'show')->name('laporan_cepat.show');
});

    // Informasi Anak (data dalam laporan — bukan milik superadmin)
    Route::delete('/anak/{id}', [InformasiAnakController::class, 'destroy'])
        ->middleware(['role:admin', 'permission:laporan.process_ppa'])->name('anak.destroy');

    // Rekapan (rekap & unduhan laporan — dibatasi per instansi + izin rekapan.export)
    Route::middleware(['role:admin', 'permission:rekapan.export'])->group(function () {
        Route::get('/rekapan', [RekapanController::class, 'index'])->name('rekapan');
        Route::post('/rekapan/export', [RekapanController::class, 'exportSimple'])->name('rekapan.export');
    });

    // Notifikasi
    Route::controller(NotifikasiController::class)->middleware('role:admin')->prefix('admin/notifikasi')->group(function () {
        Route::get('/', 'index')->name('admin.notifikasi');
        Route::get('/dropdown', 'showNotifikasi')->name('admin.notifikasi.dropdown');
        Route::get('/count', 'getCount')->name('admin.notifikasi.count');
        Route::post('/{id}/read', 'markAsRead')->name('admin.notifikasi.mark-read');
        Route::post('/{id_notif}/terima-laporan/{id_laporan}', 'terimaLaporan')->name('admin.notifikasi.terima-laporan');
    });

    // Ganti Password (Dari dalam aplikasi)
    Route::controller(GantiSandiController::class)->prefix('reset-password')->group(function () {
        Route::get('/', 'showResetForm')->name('password.reset.form');
        Route::post('/confirm', 'confirm')->name('password.confirm');
        Route::post('/reset', 'reset')->name('password.reset');
    });
    Route::post('/password/close-modal', [GantiSandiController::class, 'closeModal'])->name('password.close-modal');

    // Chat Konsultasi (khusus Admin PPA). Admin Dinsos dialihkan ke dashboard
    // oleh ChatController; endpoint mobile /api/chats tidak terpengaruh.
    Route::controller(ChatController::class)->prefix('chat')->group(function () {
        Route::get('/', 'index')->name('chat.index');
        Route::post('/send', 'send')->name('chat.send');
        Route::get('/fetch/{userId}', 'fetchMessages')->name('chat.fetch');
        Route::get('/{userId}', 'show')->name('chat.show');
    });

    // =======================
    // ROUTE ADMIN DINSOS (PJSRK)
    // =======================
    Route::middleware(['role:admin_dinsos'])
        ->prefix('dinsos')
        ->name('dinsos.')
        ->group(function () {
            Route::get('/dashboard', [DinsosDashboardController::class, 'index'])
                ->middleware('permission:dinsos.dashboard.view')->name('dashboard');
            Route::get('/dashboard/stats', [DinsosDashboardController::class, 'stats'])
                ->middleware('permission:dinsos.dashboard.view')->name('dashboard.stats');

            Route::get('/laporan', [DinsosLaporanController::class, 'index'])
                ->middleware('permission:laporan.view_dinsos')->name('laporan.index');

            // Laporan Cepat PJSRK (form ringkas dari menu Pelaporan Cepat mobile).
            // Halaman sendiri, bukan filter/tab di Laporan PJSRK, karena isinya
            // hanya data pelapor + kasus tanpa detail_pjsrk.
            Route::get('/laporan-cepat', [DinsosLaporanCepatController::class, 'index'])
                ->middleware('permission:laporan.view_dinsos')->name('laporan_cepat');
            Route::get('/laporan-cepat/{id}', [DinsosLaporanCepatController::class, 'show'])
                ->middleware('permission:laporan.view_dinsos')->name('laporan_cepat.show');

            Route::get('/layanan/{layanan}', [DinsosLaporanController::class, 'layanan'])
                ->middleware('permission:laporan.view_dinsos')->name('layanan');
            Route::get('/laporan/{id}', [DinsosLaporanController::class, 'show'])
                ->middleware('permission:laporan.view_dinsos')->name('laporan.show');
            Route::put('/laporan/{id}/verifikasi', [DinsosLaporanController::class, 'verifikasi'])
                ->middleware('permission:dinsos.laporan.verify')->name('laporan.verifikasi');
            Route::put('/laporan/{id}/proses', [DinsosLaporanController::class, 'proses'])
                ->middleware('permission:laporan.process_dinsos')->name('laporan.proses');
            Route::put('/laporan/{id}/selesai', [DinsosLaporanController::class, 'selesai'])
                ->middleware('permission:dinsos.laporan.finish')->name('laporan.selesai');
            Route::put('/laporan/{id}/tolak', [DinsosLaporanController::class, 'tolak'])
                ->middleware('permission:dinsos.laporan.reject')->name('laporan.tolak');

            // Profil pribadi Admin Dinsos
            Route::get('/profil', [InstansiProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/profil', [InstansiProfileController::class, 'update'])->name('profile.update');
            Route::put('/profil/password', [InstansiProfileController::class, 'updatePassword'])->name('profile.password');
            Route::delete('/profil/avatar', [InstansiProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');
        });

    // =======================
    // ROUTE SUPERADMIN
    // =======================
    Route::middleware(['role:superadmin'])->prefix('superadmin')->name('superadmin.')->group(function () {
        Route::get('/dashboard', [SuperadminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/system/backup', [SuperadminDashboardController::class, 'runBackup'])->name('system.backup');
        Route::get('/system/backup/download/{filename}', [SuperadminDashboardController::class, 'downloadBackup'])
            ->where('filename', '[A-Za-z0-9._-]+')
            ->name('system.backup.download');

        // Akun
        Route::post('/akun/{id}/reset-password', [SuperadminAkunController::class, 'resetPassword'])->name('akun.reset-password');
        Route::post('/akun/{id}/toggle-status', [SuperadminAkunController::class, 'toggleStatus'])->name('akun.toggle-status');
        Route::resource('akun', SuperadminAkunController::class)->except(['show']);

        // Role & Permission
        Route::resource('roles', SuperadminRoleController::class)->except(['show']);

        // Konfigurasi Sistem
        Route::get('/settings', [SuperadminSettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [SuperadminSettingController::class, 'update'])->name('settings.update');

        // Berita "Informasi Terkini" halaman utama (dikelola dari halaman Settings)
        Route::post('/settings/informasi', [SuperadminInformasiController::class, 'store'])->name('informasi.store');
        Route::put('/settings/informasi/{informasi}', [SuperadminInformasiController::class, 'update'])->name('informasi.update');
        Route::delete('/settings/informasi/{informasi}', [SuperadminInformasiController::class, 'destroy'])->name('informasi.destroy');

        // Profil pribadi superadmin (nama/email/no. HP + ganti password).
        // Role & status sengaja tidak dapat diubah dari sini.
        Route::get('/profil', [SuperadminProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profil', [SuperadminProfileController::class, 'update'])->name('profile.update');
        Route::put('/profil/password', [SuperadminProfileController::class, 'updatePassword'])->name('profile.password');
        Route::delete('/profil/avatar', [SuperadminProfileController::class, 'destroyAvatar'])->name('profile.avatar.destroy');

        // Audit Aktivitas Sistem (metadata saja — tanpa isi laporan / identitas pelapor)
        Route::get('/audit', [SuperadminAuditController::class, 'index'])->name('audit.index');
        Route::get('/audit/{id}', [SuperadminAuditController::class, 'show'])->name('audit.show');

        // Keamanan & Akses (kelola sesi login aktif, token API Sanctum, & login gagal)
        Route::get('/security', [SuperadminSecurityController::class, 'index'])->name('security.index');
        Route::delete('/security/sessions/{sessionId}', [SuperadminSecurityController::class, 'revokeSession'])
            ->where('sessionId', '[A-Za-z0-9_-]+')
            ->name('security.sessions.revoke');
        Route::post('/security/sessions/revoke-others', [SuperadminSecurityController::class, 'revokeOtherSessions'])
            ->name('security.sessions.revoke-others');
        Route::delete('/security/tokens/{tokenId}', [SuperadminSecurityController::class, 'revokeToken'])
            ->whereNumber('tokenId')
            ->name('security.tokens.revoke');
        Route::post('/security/tokens/prune-expired', [SuperadminSecurityController::class, 'pruneExpiredTokens'])
            ->name('security.tokens.prune-expired');
        Route::post('/security/ip-blocks', [SuperadminSecurityController::class, 'blockIp'])
            ->name('security.ip.block');
        Route::delete('/security/ip-blocks/{ip}', [SuperadminSecurityController::class, 'unblockIp'])
            ->where('ip', '[0-9a-fA-F:.]+')
            ->name('security.ip.unblock');
        Route::post('/security/failed-logins/unlock', [SuperadminSecurityController::class, 'clearRateLimit'])
            ->name('security.ratelimit.clear');
    });
});

// =======================
// ROUTE UMUM (WEB MIDDLEWARE)
// =======================
Route::middleware('web')->group(function () {
    // Logout (di dalam middleware web agar tetap mengarah ke halaman utama
    // meskipun sesi telah kedaluwarsa, tetap terproteksi CSRF)
    Route::post('/logout', function () {
        if (Auth::check()) {
            Auth::user()->forceFill(['last_logout_at' => now()])->save();
            Auth::logout();
        }

        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('index');
    })->name('logout');

    // OTP
    Route::post('/send-otp', [OtpController::class, 'sendOtp'])->name('send.otp');
    Route::get('/otp', [OtpController::class, 'showOtpForm'])->name('otp.form');
    Route::post('/otp', [OtpController::class, 'verifyOtp'])->name('otp.verify');

    // Reset Password setelah OTP
    Route::get('/new-password', [ResetPasswordController::class, 'showNewPasswordForm'])->name('password.new');
    Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('otp.reset');
});
