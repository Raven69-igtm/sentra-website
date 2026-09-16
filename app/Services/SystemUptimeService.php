<?php

namespace App\Services;

use App\Models\SystemDailyUptime;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mengelola pencatatan dan kalkulasi durasi aktif (uptime) server per hari kalender.
 */
class SystemUptimeService
{
    public const SECONDS_PER_DAY = 86400;

    /**
     * Ambil uptime berjalan server MySQL/MariaDB saat ini (detik), fallback ke cache.
     */
    public function getCurrentServerUptimeSeconds(): int
    {
        try {
            $driver = DB::connection()->getDriverName();
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $row = DB::selectOne("SHOW GLOBAL STATUS LIKE 'Uptime'");
                $value = is_object($row) ? ($row->Value ?? $row->value ?? null) : null;

                if (is_numeric($value) && (int) $value >= 0) {
                    return (int) $value;
                }
            }
        } catch (\Throwable $e) {
            // Fallback ke penanda waktu di cache.
        }

        $monitoredSince = (int) Cache::rememberForever(
            'sentra.dashboard.monitored_since',
            fn () => Carbon::now()->timestamp
        );

        return max(0, Carbon::now()->timestamp - $monitoredSince);
    }

    /**
     * Sinkronisasi durasi aktif server ke tabel system_daily_uptimes secara idempoten.
     * Menangani pergantian hari (lintas tengah malam) dan restart server tanpa double-counting.
     *
     * @return int Uptime server saat ini (detik)
     */
    public function sync(?Carbon $now = null, ?int $overrideUptimeSeconds = null): int
    {
        $now = ($now ?? Carbon::now())->copy()->startOfSecond();
        $uptimeSeconds = max(0, $overrideUptimeSeconds ?? $this->getCurrentServerUptimeSeconds());

        if (! $this->hasStorageTable()) {
            return $uptimeSeconds;
        }

        $bootAt = $now->copy()->subSeconds($uptimeSeconds);

        try {
            $lastRow = SystemDailyUptime::query()
                ->whereNotNull('last_synced_at')
                ->orderByDesc('last_synced_at')
                ->first();

            if ($lastRow && $lastRow->last_synced_at && $lastRow->last_boot_at) {
                $sameBoot = abs($bootAt->getTimestamp() - $lastRow->last_boot_at->getTimestamp()) <= 5;

                if ($sameBoot) {
                    $segmentStart = $lastRow->last_synced_at->copy();
                } else {
                    $segmentStart = $bootAt->greaterThan($lastRow->last_synced_at)
                        ? $bootAt->copy()
                        : $lastRow->last_synced_at->copy();
                }
            } else {
                // Sinkronisasi awal: batasi maksimal 30 hari ke belakang agar efisien.
                $minStart = $now->copy()->subDays(30)->startOfDay();
                $segmentStart = $bootAt->lessThan($minStart) ? $minStart : $bootAt->copy();
            }

            if ($segmentStart->greaterThanOrEqualTo($now)) {
                $this->ensureDateRowExists($now->toDateString(), $bootAt, $now);

                return $uptimeSeconds;
            }

            $cursor = $segmentStart->copy();

            while ($cursor->lessThan($now)) {
                $nextDayStart = $cursor->copy()->addDay()->startOfDay();
                $sliceEnd = $nextDayStart->lessThan($now) ? $nextDayStart : $now;
                $delta = max(0, (int) $cursor->diffInSeconds($sliceEnd, false));

                if ($delta > 0) {
                    $dateKey = $cursor->toDateString();
                    $row = SystemDailyUptime::query()->firstOrNew(['uptime_date' => $dateKey]);
                    $existing = (int) ($row->uptime_seconds ?? 0);
                    $row->uptime_seconds = min(self::SECONDS_PER_DAY, $existing + $delta);
                    $row->last_boot_at = $bootAt;
                    $row->last_synced_at = $sliceEnd;
                    $row->save();
                }

                $cursor = $sliceEnd->copy();
            }
        } catch (\Throwable $e) {
            // Jangan gagalkan render dashboard bila penyimpanan uptime sementara bermasalah.
        }

        return $uptimeSeconds;
    }

    /**
     * Susun seri durasi aktif sistem per hari selama N hari terakhir untuk grafik Dashboard Superadmin.
     *
     * @return array{
     *     days: int,
     *     labels: array<int, string>,
     *     full_dates: array<int, string>,
     *     seconds: array<int, int>,
     *     minutes: array<int, int>,
     *     hours: array<int, float>,
     *     formatted: array<int, string>,
     *     percents: array<int, float>,
     *     today: int,
     *     today_seconds: int,
     *     today_label: string,
     *     today_short: string,
     *     total_7d: int,
     *     total_7d_seconds: int,
     *     total_7d_label: string,
     *     total_7d_short: string,
     *     average: float,
     *     average_seconds: int,
     *     average_label: string,
     *     average_short: string,
     *     peak_value: int,
     *     peak_label: string,
     *     peak_formatted: string
     * }
     */
    public function getDailySeries(int $days = 7, ?Carbon $today = null): array
    {
        $days = max(1, $days);
        $today = ($today ?? Carbon::today())->copy()->startOfDay();
        $startDate = $today->copy()->subDays($days - 1);

        $rowsByDate = collect();
        if ($this->hasStorageTable()) {
            try {
                $rowsByDate = SystemDailyUptime::query()
                    ->whereBetween('uptime_date', [$startDate->toDateString(), $today->toDateString()])
                    ->get()
                    ->keyBy(fn (SystemDailyUptime $item) => $item->uptime_date->toDateString());
            } catch (\Throwable $e) {
                $rowsByDate = collect();
            }
        }

        $labels = [];
        $fullDates = [];
        $secondsList = [];
        $minutesList = [];
        $hoursList = [];
        $formattedList = [];
        $percentsList = [];
        $peakSeconds = 0;
        $peakLabel = '-';

        for ($i = 0; $i < $days; $i++) {
            $date = $startDate->copy()->addDays($i);
            $dateKey = $date->toDateString();
            $row = $rowsByDate->get($dateKey);

            $sec = $row ? min(self::SECONDS_PER_DAY, max(0, (int) $row->uptime_seconds)) : 0;
            $min = intdiv($sec, 60);
            $hrs = round($sec / 3600, 2);
            $pct = round(($sec / self::SECONDS_PER_DAY) * 100, 1);
            $shortLabel = $date->copy()->locale('id')->translatedFormat('d M');

            $labels[] = $shortLabel;
            $fullDates[] = $date->copy()->locale('id')->translatedFormat('D, d M Y');
            $secondsList[] = $sec;
            $minutesList[] = $min;
            $hoursList[] = $hrs;
            $formattedList[] = $this->formatDuration($sec);
            $percentsList[] = $pct;

            if ($sec >= $peakSeconds && $sec > 0) {
                $peakSeconds = $sec;
                $peakLabel = $shortLabel;
            }
        }

        $todaySeconds = $secondsList !== [] ? $secondsList[count($secondsList) - 1] : 0;
        $totalSeconds = array_sum($secondsList);
        $avgSeconds = (int) round($totalSeconds / $days);

        return [
            'days' => $days,
            'labels' => $labels,
            'full_dates' => $fullDates,
            'seconds' => $secondsList,
            'minutes' => $minutesList,
            'hours' => $hoursList,
            'formatted' => $formattedList,
            'percents' => $percentsList,
            'today' => intdiv($todaySeconds, 60),
            'today_seconds' => $todaySeconds,
            'today_label' => $this->formatDuration($todaySeconds),
            'today_short' => $this->formatDuration($todaySeconds, compact: true),
            'total_7d' => intdiv($totalSeconds, 60),
            'total_7d_seconds' => $totalSeconds,
            'total_7d_label' => $this->formatDuration($totalSeconds),
            'total_7d_short' => $this->formatDuration($totalSeconds, compact: true),
            'average' => round($avgSeconds / 3600, 1),
            'average_seconds' => $avgSeconds,
            'average_label' => $this->formatDuration($avgSeconds),
            'average_short' => $this->formatDuration($avgSeconds, compact: true) . '/hr',
            'peak_value' => intdiv($peakSeconds, 60),
            'peak_label' => $peakLabel,
            'peak_formatted' => $this->formatDuration($peakSeconds),
        ];
    }

    /**
     * Format durasi detik menjadi "7 jam 48 menit" atau versi ringkas "7j 48m".
     */
    public function formatDuration(int $seconds, bool $compact = false): string
    {
        $totalMinutes = intdiv(max(0, $seconds), 60);
        $hours = intdiv($totalMinutes, 60);
        $minutes = $totalMinutes % 60;

        if ($compact) {
            if ($hours > 0 && $minutes > 0) {
                return "{$hours}j {$minutes}m";
            }

            if ($hours > 0) {
                return "{$hours}j";
            }

            return "{$minutes}m";
        }

        if ($hours > 0 && $minutes > 0) {
            return "{$hours} jam {$minutes} menit";
        }

        if ($hours > 0) {
            return "{$hours} jam";
        }

        return "{$minutes} menit";
    }

    /**
     * Format total uptime server sejak boot terakhir (bisa lebih dari 24 jam).
     */
    public function formatContinuousUptime(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $days = intdiv($seconds, self::SECONDS_PER_DAY);
        $hours = intdiv($seconds % self::SECONDS_PER_DAY, 3600);
        $minutes = intdiv($seconds % 3600, 60);

        if ($days > 0) {
            return "{$days} hari {$hours} jam";
        }

        return $this->formatDuration($seconds);
    }

    private function ensureDateRowExists(string $dateKey, Carbon $bootAt, Carbon $now): void
    {
        $row = SystemDailyUptime::query()->firstOrNew(['uptime_date' => $dateKey]);
        if (! $row->exists) {
            $row->uptime_seconds = 0;
        }
        $row->last_boot_at = $bootAt;
        $row->last_synced_at = $now;
        $row->save();
    }

    private function hasStorageTable(): bool
    {
        try {
            return Schema::hasTable('system_daily_uptimes');
        } catch (\Throwable $e) {
            return false;
        }
    }
}
