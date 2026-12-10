<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Menyelaraskan seluruh kriteria, atribut (Cost/Benefit), dan bobot TOPSIS
     * untuk Mode 1 (pns_to_dinas) dan Mode 2 (dinas_to_pns) agar 100% sesuai
     * dengan 2 file Excel acuan pengujian skripsi:
     *
     * Mode 1 (PNS -> Unit Kerja):
     *   C1 jarak_dinas           | Cost    | 0.35
     *   C2 formasi_jabatan       | Benefit | 0.20 (<=1: 1, 2-3: 2, >3: 3)
     *   C3 kebutuhan_unit_tujuan | Cost    | 0.20 (<=50%: 1, 51-75%: 2, >75%: 3)
     *   C4 kesesuaian_wilayah    | Benefit | 0.25 (Beda Kec: 1, Sama Kec Beda Desa: 2, Sama Kec & Desa: 3)
     *
     * Mode 2 (Dinas -> PNS):
     *   C1 jarak_pns             | Benefit | 0.35 (semakin jauh semakin diprioritaskan keluar)
     *   C2 masa_jabatan_pns      | Benefit | 0.20 (YEARFRAC basis 1)
     *   C3 masa_kerja_pns        | Benefit | 0.15 (YEARFRAC basis 1)
     *   C4 kebutuhan_unit_asal   | Cost    | 0.30 (lowongan pegawai = max(0, ABK - Bezetting))
     */
    public function up(): void
    {
        $now = now();

        // ---- MODE 1: pns_to_dinas (4 Kriteria sesuai Excel Revisi) ----
        DB::table('topsis_kriteria')->where('kategori_mode', 'pns_to_dinas')->delete();
        DB::table('topsis_kriteria')->insert([
            [
                'kode_kriteria' => 'C1',
                'kategori_mode' => 'pns_to_dinas',
                'parameter_key' => 'jarak_dinas',
                'nama_kriteria' => 'Jarak Domisili ke Unit Kerja Tujuan (Km)',
                'bobot' => 0.35,
                'atribut' => 'cost',
                'is_active' => true,
                'keterangan' => 'Jarak domisili ke unit kerja tujuan (km); semakin dekat semakin diprioritaskan (Cost).',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kode_kriteria' => 'C2',
                'kategori_mode' => 'pns_to_dinas',
                'parameter_key' => 'formasi_jabatan',
                'nama_kriteria' => 'Formasi Jabatan',
                'bobot' => 0.20,
                'atribut' => 'benefit',
                'is_active' => true,
                'keterangan' => 'Ketersediaan formasi lowong cocok: 1 (Pas) = 1, 2–3 (Cukup) = 2, >3 (Tersedia banyak) = 3.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kode_kriteria' => 'C3',
                'kategori_mode' => 'pns_to_dinas',
                'parameter_key' => 'kebutuhan_unit_tujuan',
                'nama_kriteria' => 'Kebutuhan Pegawai Unit Tujuan',
                'bobot' => 0.20,
                'atribut' => 'cost',
                'is_active' => true,
                'keterangan' => 'Persentase Bezetting/ABK unit tujuan: ≤50% (Sangat Kurang) = 1, 51%–75% (Kurang) = 2, >75% (Cukup) = 3.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kode_kriteria' => 'C4',
                'kategori_mode' => 'pns_to_dinas',
                'parameter_key' => 'kesesuaian_wilayah',
                'nama_kriteria' => 'Wilayah',
                'bobot' => 0.25,
                'atribut' => 'benefit',
                'is_active' => true,
                'keterangan' => 'Kesesuaian wilayah PNS & Unit Tujuan: Beda Kecamatan = 1, Kecamatan Sama Desa Beda = 2, Kecamatan & Desa Sama = 3.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        // ---- MODE 2: dinas_to_pns (4 Kriteria sesuai Excel BKPSDM) ----
        DB::table('topsis_kriteria')->where('kategori_mode', 'dinas_to_pns')->delete();
        DB::table('topsis_kriteria')->insert([
            [
                'kode_kriteria' => 'C1',
                'kategori_mode' => 'dinas_to_pns',
                'parameter_key' => 'jarak_pns',
                'nama_kriteria' => 'Jarak Domisili ke Tempat Kerja (Km)',
                'bobot' => 0.35,
                'atribut' => 'benefit',
                'is_active' => true,
                'keterangan' => 'Jarak domisili ke tempat kerja saat ini (km); semakin jauh semakin diprioritaskan mutasi (Benefit).',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kode_kriteria' => 'C2',
                'kategori_mode' => 'dinas_to_pns',
                'parameter_key' => 'masa_jabatan_pns',
                'nama_kriteria' => 'Masa Jabatan (TMT Jabatan)',
                'bobot' => 0.20,
                'atribut' => 'benefit',
                'is_active' => true,
                'keterangan' => 'Lama menjabat dari TMT Jabatan (YEARFRAC); semakin lama semakin diprioritaskan.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kode_kriteria' => 'C3',
                'kategori_mode' => 'dinas_to_pns',
                'parameter_key' => 'masa_kerja_pns',
                'nama_kriteria' => 'Masa Kerja (TMT CPNS)',
                'bobot' => 0.15,
                'atribut' => 'benefit',
                'is_active' => true,
                'keterangan' => 'Lama masa kerja dari TMT CPNS (YEARFRAC); semakin lama semakin diprioritaskan.',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'kode_kriteria' => 'C4',
                'kategori_mode' => 'dinas_to_pns',
                'parameter_key' => 'kebutuhan_unit_asal',
                'nama_kriteria' => 'Kebutuhan Organisasi Awal',
                'bobot' => 0.30,
                'atribut' => 'cost',
                'is_active' => true,
                'keterangan' => 'Jumlah lowongan pegawai = max(0, ABK - Bezetting) pada unit kerja saat ini; semakin kecil / mendekati 0 semakin diperbolehkan (Cost).',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        // Rollback sederhana: kembalikan C1 dinas_to_pns ke cost
        DB::table('topsis_kriteria')
            ->where('kategori_mode', 'dinas_to_pns')
            ->where('parameter_key', 'jarak_pns')
            ->update(['atribut' => 'cost', 'updated_at' => now()]);
    }
};
