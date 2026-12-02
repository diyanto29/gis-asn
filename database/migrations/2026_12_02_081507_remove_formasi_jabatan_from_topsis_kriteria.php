<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Menghapus kriteria C4 (Formasi Jabatan) dari Mode 1 (pns_to_dinas),
     * menggeser C5 (Kebutuhan Pegawai Unit Kerja Saat Ini) menjadi C4,
     * serta menormalisasi ulang bobot Mode 1 agar total tepat 1.00 (100%):
     *   C1 = 0.35 (cost), C2 = 0.25 (benefit), C3 = 0.20 (benefit), C4 = 0.20 (benefit).
     */
    public function up(): void
    {
        // 1. Hapus kriteria formasi_jabatan pada mode pns_to_dinas
        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'formasi_jabatan')
            ->delete();

        // 2. Geser kebutuhan_unit_asal dari C5 menjadi C4 dengan bobot 0.20
        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'kebutuhan_unit_asal')
            ->update([
                'kode_kriteria' => 'C4',
                'bobot' => 0.20,
                'updated_at' => now(),
            ]);

        // 3. Sesuaikan bobot C1, C2, C3 agar total bobot = 1.00 (0.35 + 0.25 + 0.20 + 0.20)
        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'jarak_dinas')
            ->update(['bobot' => 0.35, 'updated_at' => now()]);

        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'masa_jabatan')
            ->update(['bobot' => 0.25, 'updated_at' => now()]);

        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'masa_kerja')
            ->update(['bobot' => 0.20, 'updated_at' => now()]);
    }

    /**
     * Rollback: kembalikan 5 kriteria semula pada Mode 1 (pns_to_dinas).
     */
    public function down(): void
    {
        // 1. Kembalikan kebutuhan_unit_asal dari C4 ke C5 (bobot 0.15)
        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'kebutuhan_unit_asal')
            ->update([
                'kode_kriteria' => 'C5',
                'bobot' => 0.15,
                'updated_at' => now(),
            ]);

        // 2. Insert kembali C4 formasi_jabatan jika belum ada
        $exists = DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'formasi_jabatan')
            ->exists();

        if (!$exists) {
            DB::table('topsis_kriteria')->insert([
                'kode_kriteria' => 'C4',
                'kategori_mode' => 'pns_to_dinas',
                'parameter_key' => 'formasi_jabatan',
                'nama_kriteria' => 'Formasi Jabatan',
                'bobot' => 0.15,
                'atribut' => 'benefit',
                'is_active' => true,
                'keterangan' => 'Ketersediaan formasi jabatan yang sesuai pada unit kerja tujuan.',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3. Kembalikan bobot awal (0.35 + 0.20 + 0.15 + 0.15 + 0.15 = 1.00)
        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'jarak_dinas')
            ->update(['bobot' => 0.35, 'updated_at' => now()]);

        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'masa_jabatan')
            ->update(['bobot' => 0.20, 'updated_at' => now()]);

        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'masa_kerja')
            ->update(['bobot' => 0.15, 'updated_at' => now()]);
    }
};
