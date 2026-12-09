<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Mengubah atribut kriteria 'kebutuhan_unit_asal' menjadi 'cost' (Opsi A):
     * Nilai kriteria = max(0, ABK - Bezetting). Semakin kecil / mendekati 0, semakin diprioritaskan.
     */
    public function up(): void
    {
        DB::table('topsis_kriteria')
            ->where('parameter_key', 'kebutuhan_unit_asal')
            ->update([
                'atribut' => 'cost',
                'keterangan' => 'Selisih kebutuhan pegawai unit saat ini: max(0, ABK - Bezetting). Semakin kecil / mendekati 0 (terpenuhi), semakin diprioritaskan (Cost).',
                'updated_at' => now(),
            ]);
    }

    /**
     * Rollback ke atribut 'benefit' berbasis klasifikasi persentase.
     */
    public function down(): void
    {
        DB::table('topsis_kriteria')
            ->where('parameter_key', 'kebutuhan_unit_asal')
            ->update([
                'atribut' => 'benefit',
                'keterangan' => 'Persentase Bezetting/ABK unit saat ini: >=100% Lengkap (3), >=50% Cukup (2), <50% Kurang (1).',
                'updated_at' => now(),
            ]);
    }
};
