<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Backup database otomatis setiap hari pukul 02:00 (retensi 14 hari).
Schedule::command('sentra:backup-db')->dailyAt('02:00');

// Bersihkan audit lama setiap hari; arsip JSONL ditulis lebih dulu.
Schedule::command('audit:prune')->dailyAt('02:30');

// Catat durasi aktif (uptime) sistem harian setiap 5 menit agar riwayat akurat 24/7.
Schedule::command('sentra:record-uptime')->everyFiveMinutes();
