<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Mengembalikan kriteria C4 (Formasi Jabatan) agar tetap masuk dalam perhitungan TOPSIS Mode 1
     * (total 5 kriteria: C1=0.35, C2=0.20, C3=0.15, C4=0.15, C5=0.15 = 1.00),
     * sementara penampilannya di halaman Master Kriteria disembunyikan pada layer Controller.
     */
    public function up(): void
    {
        // 1. Geser kebutuhan_unit_asal kembali ke C5 dengan bobot 0.15
        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'kebutuhan_unit_asal')
            ->update([
                'kode_kriteria' => 'C5',
                'bobot' => 0.15,
                'is_active' => true,
                'updated_at' => now(),
            ]);

        // 2. Pastikan C4 formasi_jabatan aktif di pns_to_dinas dengan bobot 0.15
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
        } else {
            DB::table('topsis_kriteria')
                ->where('kategori_mode', 'pns_to_dinas')
                ->where('parameter_key', 'formasi_jabatan')
                ->update([
                    'kode_kriteria' => 'C4',
                    'bobot' => 0.15,
                    'is_active' => true,
                    'updated_at' => now(),
                ]);
        }

        // 3. Kembalikan bobot C1, C2, C3 sehingga total tepat 1.00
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

    /**
     * Rollback: hapus kembali kriteria formasi_jabatan dan jadikan Mode 1 memakai 4 kriteria.
     */
    public function down(): void
    {
        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'formasi_jabatan')
            ->delete();

        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'pns_to_dinas')
            ->where('parameter_key', 'kebutuhan_unit_asal')
            ->update(['kode_kriteria' => 'C4', 'bobot' => 0.20, 'updated_at' => now()]);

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
};
