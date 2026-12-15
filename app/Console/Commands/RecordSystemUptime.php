<?php

namespace App\Console\Commands;

use App\Services\SystemUptimeService;
use Illuminate\Console\Command;

class RecordSystemUptime extends Command
{
    protected $signature = 'sentra:record-uptime';

    protected $description = 'Sinkronisasi durasi aktif (uptime) server harian ke tabel system_daily_uptimes';

    public function handle(SystemUptimeService $uptimeService): int
    {
        $uptimeService->sync();
        $series = $uptimeService->getDailySeries(1);

        $this->info('Uptime harian tercatat: ' . $series['today_label']);

        return self::SUCCESS;
    }
}
