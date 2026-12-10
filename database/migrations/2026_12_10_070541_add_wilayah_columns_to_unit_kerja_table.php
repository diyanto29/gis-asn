<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            if (!Schema::hasColumn('unit_kerja', 'provinsi')) {
                $table->string('provinsi', 100)->nullable()->after('alamat_kantor');
            }
            if (!Schema::hasColumn('unit_kerja', 'kabupaten_kota')) {
                $table->string('kabupaten_kota', 100)->nullable()->after('provinsi');
            }
            if (!Schema::hasColumn('unit_kerja', 'kecamatan')) {
                $table->string('kecamatan', 100)->nullable()->after('kabupaten_kota');
            }
            if (!Schema::hasColumn('unit_kerja', 'kelurahan_desa')) {
                $table->string('kelurahan_desa', 100)->nullable()->after('kecamatan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('unit_kerja', function (Blueprint $table) {
            $cols = array_filter(
                ['provinsi', 'kabupaten_kota', 'kecamatan', 'kelurahan_desa'],
                fn ($col) => Schema::hasColumn('unit_kerja', $col)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
