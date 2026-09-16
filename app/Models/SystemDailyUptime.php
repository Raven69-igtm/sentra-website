<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Akumulasi durasi aktif (uptime) server per tanggal kalender.
 */
class SystemDailyUptime extends Model
{
    protected $table = 'system_daily_uptimes';

    protected $fillable = [
        'uptime_date',
        'uptime_seconds',
        'last_boot_at',
        'last_synced_at',
    ];

    protected $casts = [
        'uptime_date' => 'date',
        'uptime_seconds' => 'integer',
        'last_boot_at' => 'datetime',
        'last_synced_at' => 'datetime',
    ];
}
