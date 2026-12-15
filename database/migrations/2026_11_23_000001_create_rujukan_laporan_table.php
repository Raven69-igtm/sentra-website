<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rujukan_laporan')) {
            Schema::create('rujukan_laporan', function (Blueprint $table) {
                $table->id();
                $table->string('id_laporan', 50)->index();
                $table->unsignedBigInteger('dirujuk_oleh')->nullable()->index();
                $table->string('nama_petugas', 100)->nullable();
                $table->string('instansi_tujuan', 150);
                $table->string('jenis_layanan', 100);
                $table->string('nomor_surat', 100)->nullable();
                $table->text('catatan_petugas')->nullable();
                $table->text('pesan_pelapor')->nullable();
                $table->timestamp('dirujuk_at')->useCurrent();
                $table->timestamps();

                $table->foreign('id_laporan')
                    ->references('id_laporan')
                    ->on('laporan')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('rujukan_laporan');
    }
};
