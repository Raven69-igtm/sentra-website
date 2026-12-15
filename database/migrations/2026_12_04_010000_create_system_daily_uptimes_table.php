<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('system_daily_uptimes', function (Blueprint $table) {
            $table->id();
            $table->date('uptime_date')->unique();
            $table->unsignedInteger('uptime_seconds')->default(0);
            $table->timestamp('last_boot_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_daily_uptimes');
    }
};
