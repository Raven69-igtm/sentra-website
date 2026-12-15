<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rujukan_laporan')) {
            return;
        }

        Schema::table('rujukan_laporan', function (Blueprint $table) {
            if (! Schema::hasColumn('rujukan_laporan', 'ringkasan_rujukan')) {
                $table->text('ringkasan_rujukan')->nullable()->after('nomor_surat');
            }
            if (! Schema::hasColumn('rujukan_laporan', 'nama_penandatangan')) {
                $table->string('nama_penandatangan', 120)->nullable()->after('pesan_pelapor');
            }
            if (! Schema::hasColumn('rujukan_laporan', 'jabatan_penandatangan')) {
                $table->string('jabatan_penandatangan', 150)->nullable()->after('nama_penandatangan');
            }
            if (! Schema::hasColumn('rujukan_laporan', 'nip_penandatangan')) {
                $table->string('nip_penandatangan', 50)->nullable()->after('jabatan_penandatangan');
            }
            if (! Schema::hasColumn('rujukan_laporan', 'bukti_path')) {
                $table->string('bukti_path', 255)->nullable()->after('nip_penandatangan');
            }
            if (! Schema::hasColumn('rujukan_laporan', 'bukti_nama_asli')) {
                $table->string('bukti_nama_asli', 255)->nullable()->after('bukti_path');
            }
            if (! Schema::hasColumn('rujukan_laporan', 'bukti_uploaded_at')) {
                $table->timestamp('bukti_uploaded_at')->nullable()->after('bukti_nama_asli');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('rujukan_laporan')) {
            return;
        }

        Schema::table('rujukan_laporan', function (Blueprint $table) {
            $columns = array_filter([
                'ringkasan_rujukan',
                'nama_penandatangan',
                'jabatan_penandatangan',
                'nip_penandatangan',
                'bukti_path',
                'bukti_nama_asli',
                'bukti_uploaded_at',
            ], fn (string $col) => Schema::hasColumn('rujukan_laporan', $col));

            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
