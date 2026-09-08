<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('akun', function (Blueprint $table) {
            if (! Schema::hasColumn('akun', 'google_id')) {
                $table->string('google_id', 120)->nullable()->unique()->after('email');
            }
            if (! Schema::hasColumn('akun', 'avatar')) {
                $table->string('avatar', 500)->nullable()->after('google_id');
            }
            if (! Schema::hasColumn('akun', 'email_verified_at')) {
                $table->timestamp('email_verified_at')->nullable()->after('avatar');
            }
            if (! Schema::hasColumn('akun', 'otp_reset_token')) {
                $table->string('otp_reset_token', 128)->nullable()->after('otp_expiry');
            }
            if (! Schema::hasColumn('akun', 'otp_reset_token_expiry')) {
                $table->timestamp('otp_reset_token_expiry')->nullable()->after('otp_reset_token');
            }
        });

        // Izinkan notelp nullable untuk user baru via Login Google, dan perbesar kolom otp agar muat hash bcrypt.
        Schema::table('akun', function (Blueprint $table) {
            $table->string('notelp', 255)->nullable()->change();
            $table->string('otp', 255)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('akun', function (Blueprint $table) {
            $drops = [];
            foreach (['google_id', 'avatar', 'email_verified_at', 'otp_reset_token', 'otp_reset_token_expiry'] as $col) {
                if (Schema::hasColumn('akun', $col)) {
                    $drops[] = $col;
                }
            }
            if ($drops !== []) {
                $table->dropColumn($drops);
            }
        });
    }
};
