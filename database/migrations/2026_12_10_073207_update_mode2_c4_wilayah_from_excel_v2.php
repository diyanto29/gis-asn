<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Memperbarui kriteria Mode 2 (dinas_to_pns) sesuai file Excel revisi terbaru
     * "TOPSIS_Rekomendasi BKPSDM_XYZ mencari PNS (2).xlsx":
     *   C1: jarak_pns        | Benefit | 0.35
     *   C2: masa_jabatan_pns | Benefit | 0.20
     *   C3: masa_kerja_pns   | Benefit | 0.20
     *   C4: wilayah_pns      | Cost    | 0.25 (Di luar Kabupaten = 1, Beda Kecamatan = 2, Masih Satu Kecamatan = 3)
     */
    public function up(): void
    {
        $now = now();

        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'dinas_to_pns')
            ->where('kode_kriteria', 'C3')
            ->update([
                'bobot' => 0.20,
                'updated_at' => $now,
            ]);

        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'dinas_to_pns')
            ->where('kode_kriteria', 'C4')
            ->update([
                'parameter_key' => 'wilayah_pns',
                'nama_kriteria' => 'Wilayah',
                'bobot' => 0.25,
                'atribut' => 'cost',
                'is_active' => true,
                'keterangan' => 'Domisili PNS terhadap unit kerja saat ini: Di luar Kabupaten = 1, Beda Kecamatan = 2, Masih Satu Kecamatan = 3 (Cost).',
                'updated_at' => $now,
            ]);

        // Lengkapi kabupaten & kecamatan kantor pusat BKPSDM jika masih kosong
        DB::table('unit_kerja')
            ->where('nama_unit', 'like', '%BADAN KEPEGAWAIAN DAN PENGEMBANGAN SUMBER DAYA MANUSIA%')
            ->where(function ($q) {
                $q->whereNull('kecamatan')->orWhere('kecamatan', '');
            })
            ->update([
                'provinsi' => 'Jawa Barat',
                'kabupaten_kota' => 'Kabupaten Indramayu',
                'kecamatan' => 'Indramayu',
                'updated_at' => $now,
            ]);
    }

    public function down(): void
    {
        $now = now();

        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'dinas_to_pns')
            ->where('kode_kriteria', 'C3')
            ->update(['bobot' => 0.15, 'updated_at' => $now]);

        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'dinas_to_pns')
            ->where('kode_kriteria', 'C4')
            ->update([
                'parameter_key' => 'kebutuhan_unit_asal',
                'nama_kriteria' => 'Kebutuhan Organisasi Awal',
                'bobot' => 0.30,
                'atribut' => 'cost',
                'updated_at' => $now,
            ]);
    }
};
