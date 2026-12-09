<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Menjadikan kriteria 'formasi_jabatan' pada Mode 1 (pns_to_dinas) berada di C5
     * dengan status default OFF (is_active = false, bobot = 0.00) agar tetap dapat di-ON/OFF-kan
     * melalui Master Kriteria, sementara 4 kriteria aktif (C1-C4) memiliki total bobot tepat 100% (1.00):
     *   C1 jarak_dinas = 0.35, C2 masa_jabatan = 0.20, C3 masa_kerja = 0.15, C4 kebutuhan_unit_asal = 0.30.
     */
    public function up(): void
    {
        // 1. Pindah sementara formasi_jabatan agar tidak bentrok unique (kategori_mode, kode_kriteria)
        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'formasi_jabatan')
            ->update(['kode_kriteria' => 'C5_TMP', 'updated_at' => now()]);

        // 2. Geser kebutuhan_unit_asal ke C4 aktif dengan bobot 0.30 (total C1-C4 = 1.00)
        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'kebutuhan_unit_asal')
            ->update([
                'kode_kriteria' => 'C4',
                'bobot' => 0.30,
                'is_active' => true,
                'updated_at' => now(),
            ]);

        // 3. Finalisasi formasi_jabatan di C5 dengan status default OFF (bobot 0.00)
        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'formasi_jabatan')
            ->update([
                'kode_kriteria' => 'C5',
                'bobot' => 0.00,
                'is_active' => false,
                'keterangan' => 'Opsional (ON/OFF): Ketersediaan formasi jabatan pada unit tujuan. Secara default bekerja sebagai filter syarat mutlak & kolom Keterangan.',
                'updated_at' => now(),
            ]);

        // 4. Pastikan bobot C1, C2, C3 selaras (0.35 + 0.20 + 0.15 + 0.30 = 1.00)
        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'jarak_dinas')
            ->update(['bobot' => 0.35, 'is_active' => true, 'updated_at' => now()]);

        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'masa_jabatan')
            ->update(['bobot' => 0.20, 'is_active' => true, 'updated_at' => now()]);

        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'masa_kerja')
            ->update(['bobot' => 0.15, 'is_active' => true, 'updated_at' => now()]);
    }

    /**
     * Rollback: kembalikan formasi_jabatan ke C4 aktif (0.15) dan kebutuhan_unit_asal ke C5 (0.15).
     */
    public function down(): void
    {
        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'formasi_jabatan')
            ->update(['kode_kriteria' => 'C4_TMP', 'updated_at' => now()]);

        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'kebutuhan_unit_asal')
            ->update(['kode_kriteria' => 'C5', 'bobot' => 0.15, 'is_active' => true, 'updated_at' => now()]);

        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'formasi_jabatan')
            ->update(['kode_kriteria' => 'C4', 'bobot' => 0.15, 'is_active' => true, 'updated_at' => now()]);
    }
};
