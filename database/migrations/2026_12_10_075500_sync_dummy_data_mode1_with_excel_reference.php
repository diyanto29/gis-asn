<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Menyelaraskan data master dummy Mode 1 (ADI RIYANTO & 5 Unit Kerja tujuan)
     * agar 100% identik dengan file Excel acuan:
     * TOPSIS_Rekomendasi_PNS_Mencari_unit_Kerja_revisi.xlsx
     *
     * Penyelarasan mencakup:
     * 1. Wilayah (Provinsi, Kabupaten/Kota, Kecamatan, Kelurahan/Desa) Adi Riyanto & 5 Unit Kerja
     * 2. Koordinat kantor SD NEGERI CIDEMPET 2 (-6.35142300, 108.26828600 -> jarak 24.03 km)
     * 3. Bezetting, ABK, & kuota lowong Formasi Jabatan:
     *    - SD NEGERI CIDEMPET 2  : B/ABK = 5/12 (41.67%), Guru Ahli Pertama lowong = 2
     *    - SD NEGERI KAPLONGAN 2 : B/ABK = 5/8  (62.50%), Guru Ahli Pertama lowong = 1
     *    - SMP NEGERI 1 ANJATAN  : B/ABK = 5/8  (62.50%), Guru Ahli Pertama lowong = 1
     *    - SMP NEGERI 2 SLIYEG   : B/ABK = 5/8  (62.50%), Guru Ahli Pertama lowong = 1
     *    - SMP NEGERI 2 TUKDANA  : B/ABK = 5/10 (50.00%), Guru Ahli Pertama lowong = 2
     */
    public function up(): void
    {
        $now = now();

        // 1. Pastikan data wilayah ADI RIYANTO lengkap sesuai Excel (Mundu, Karangampel, Indramayu)
        DB::table('asn_master')
            ->where(function ($q) {
                $q->where('nip', '198708052020121008')
                    ->orWhere('nama', 'LIKE', '%ADI RIYANTO%');
            })
            ->update([
                'provinsi' => 'Jawa Barat',
                'kabupaten_kota' => 'Kabupaten Indramayu',
                'kecamatan' => 'Karangampel',
                'kelurahan_desa' => 'Mundu',
                'updated_at' => $now,
            ]);

        // 2. Sinkronkan wilayah, alamat, dan koordinat 5 Unit Kerja tujuan + Unit asal Adi Riyanto
        $units = [
            'SD NEGERI CIDEMPET 2' => [
                'kantor_lat' => -6.35142300,
                'kantor_lng' => 108.26828600,
                'provinsi' => 'Jawa Barat',
                'kabupaten_kota' => 'Kabupaten Indramayu',
                'kecamatan' => 'Arahan',
                'kelurahan_desa' => 'Cidempet',
                'alamat_kantor' => 'Cidempet, Kec. Arahan, Kabupaten Indramayu, Jawa Barat',
            ],
            'SD NEGERI KAPLONGAN 2' => [
                'provinsi' => 'Jawa Barat',
                'kabupaten_kota' => 'Kabupaten Indramayu',
                'kecamatan' => 'Karangampel',
                'kelurahan_desa' => 'Kaplongan Lor',
                'alamat_kantor' => 'Kaplongan Lor, Kec. Karangampel, Kabupaten Indramayu, Jawa Barat',
            ],
            'SMP NEGERI 1 ANJATAN' => [
                'provinsi' => 'Jawa Barat',
                'kabupaten_kota' => 'Kabupaten Indramayu',
                'kecamatan' => 'Anjatan',
                'kelurahan_desa' => 'Kopyah',
                'alamat_kantor' => 'Kopyah, Kec. Anjatan, Kabupaten Indramayu, Jawa Barat',
            ],
            'SMP NEGERI 2 SLIYEG' => [
                'provinsi' => 'Jawa Barat',
                'kabupaten_kota' => 'Kabupaten Indramayu',
                'kecamatan' => 'Sliyeg',
                'kelurahan_desa' => 'Tambi',
                'alamat_kantor' => 'Tambi, Kec. Sliyeg, Kabupaten Indramayu, Jawa Barat',
            ],
            'SMP NEGERI 2 TUKDANA' => [
                'provinsi' => 'Jawa Barat',
                'kabupaten_kota' => 'Kabupaten Indramayu',
                'kecamatan' => 'Tukdana',
                'kelurahan_desa' => 'Rancajawat',
                'alamat_kantor' => 'Rancajawat, Kec. Tukdana, Kabupaten Indramayu, Jawa Barat',
            ],
            'SMP NEGERI 1 KARANGAMPEL' => [
                'provinsi' => 'Jawa Barat',
                'kabupaten_kota' => 'Kabupaten Indramayu',
                'kecamatan' => 'Karangampel',
                'kelurahan_desa' => 'Karangampel',
                'alamat_kantor' => 'Karangampel, Kec. Karangampel, Kabupaten Indramayu, Jawa Barat',
            ],
        ];

        foreach ($units as $namaUnit => $attrs) {
            $attrs['updated_at'] = $now;
            DB::table('unit_kerja')
                ->where('nama_unit', $namaUnit)
                ->update($attrs);
        }

        // 3. Sinkronkan Formasi Jabatan (Bezetting, ABK, Kuota Lowong) agar tepat seperti Excel
        // 3a. SD NEGERI CIDEMPET 2: Total B/ABK = 5/12 (41.67%), Guru Ahli Pertama lowong = 2
        $cidempet = DB::table('unit_kerja')->where('nama_unit', 'SD NEGERI CIDEMPET 2')->first();
        if ($cidempet) {
            DB::table('formasi_jabatan')
                ->where('id_unit_kerja', $cidempet->id)
                ->where('nama_jabatan', 'Guru Ahli Pertama')
                ->update([
                    'bezetting_riil' => 2,
                    'kebutuhan_abk' => 4,
                    'kuota_lowong' => 2,
                    'status' => 'terbuka',
                    'updated_at' => $now,
                ]);
            DB::table('formasi_jabatan')
                ->where('id_unit_kerja', $cidempet->id)
                ->where('nama_jabatan', 'Guru Ahli Muda')
                ->update([
                    'bezetting_riil' => 2,
                    'kebutuhan_abk' => 5,
                    'kuota_lowong' => 3,
                    'status' => 'terbuka',
                    'updated_at' => $now,
                ]);
            DB::table('formasi_jabatan')
                ->where('id_unit_kerja', $cidempet->id)
                ->where('nama_jabatan', 'Guru Ahli Madya')
                ->update([
                    'bezetting_riil' => 1,
                    'kebutuhan_abk' => 3,
                    'kuota_lowong' => 2,
                    'status' => 'terbuka',
                    'updated_at' => $now,
                ]);
        }

        // 3b. SMP NEGERI 2 TUKDANA: Total B/ABK = 5/10 (50.00%), Guru Ahli Pertama lowong = 2
        $tukdana = DB::table('unit_kerja')->where('nama_unit', 'SMP NEGERI 2 TUKDANA')->first();
        if ($tukdana) {
            DB::table('formasi_jabatan')
                ->where('id_unit_kerja', $tukdana->id)
                ->where('nama_jabatan', 'Guru Ahli Pertama')
                ->update([
                    'bezetting_riil' => 1,
                    'kebutuhan_abk' => 3,
                    'kuota_lowong' => 2,
                    'status' => 'terbuka',
                    'updated_at' => $now,
                ]);
            DB::table('formasi_jabatan')
                ->where('id_unit_kerja', $tukdana->id)
                ->where('nama_jabatan', 'Guru Ahli Muda')
                ->update([
                    'bezetting_riil' => 1,
                    'kebutuhan_abk' => 3,
                    'kuota_lowong' => 2,
                    'status' => 'terbuka',
                    'updated_at' => $now,
                ]);
        }

        // 4. Sinkronkan agregasi bezetting_saat_ini, kebutuhan_abk, dan kuota_formasi_kosong pada tabel unit_kerja
        foreach (array_keys($units) as $namaUnit) {
            $unit = DB::table('unit_kerja')->where('nama_unit', $namaUnit)->first();
            if (!$unit) {
                continue;
            }
            $agg = DB::table('formasi_jabatan')
                ->where('id_unit_kerja', $unit->id)
                ->selectRaw('COALESCE(SUM(bezetting_riil), 0) as bez, COALESCE(SUM(kebutuhan_abk), 0) as abk, COALESCE(SUM(kuota_lowong), 0) as lowong')
                ->first();

            DB::table('unit_kerja')
                ->where('id', $unit->id)
                ->update([
                    'bezetting_saat_ini' => (int)($agg->bez ?? 0),
                    'kebutuhan_abk' => (int)($agg->abk ?? 0),
                    'kuota_formasi_kosong' => (int)($agg->lowong ?? 0),
                    'updated_at' => $now,
                ]);
        }
    }

    /**
     * Mengembalikan kuota formasi SD NEGERI CIDEMPET 2 & SMP NEGERI 2 TUKDANA ke kondisi sebelum migrasi.
     */
    public function down(): void
    {
        $now = now();

        $cidempet = DB::table('unit_kerja')->where('nama_unit', 'SD NEGERI CIDEMPET 2')->first();
        if ($cidempet) {
            DB::table('formasi_jabatan')->where('id_unit_kerja', $cidempet->id)->where('nama_jabatan', 'Guru Ahli Pertama')
                ->update(['bezetting_riil' => 2, 'kebutuhan_abk' => 3, 'kuota_lowong' => 1, 'updated_at' => $now]);
            DB::table('formasi_jabatan')->where('id_unit_kerja', $cidempet->id)->where('nama_jabatan', 'Guru Ahli Muda')
                ->update(['bezetting_riil' => 2, 'kebutuhan_abk' => 3, 'kuota_lowong' => 1, 'updated_at' => $now]);
            DB::table('formasi_jabatan')->where('id_unit_kerja', $cidempet->id)->where('nama_jabatan', 'Guru Ahli Madya')
                ->update(['bezetting_riil' => 1, 'kebutuhan_abk' => 2, 'kuota_lowong' => 1, 'updated_at' => $now]);
        }

        $tukdana = DB::table('unit_kerja')->where('nama_unit', 'SMP NEGERI 2 TUKDANA')->first();
        if ($tukdana) {
            DB::table('formasi_jabatan')->where('id_unit_kerja', $tukdana->id)->where('nama_jabatan', 'Guru Ahli Pertama')
                ->update(['bezetting_riil' => 1, 'kebutuhan_abk' => 2, 'kuota_lowong' => 1, 'updated_at' => $now]);
            DB::table('formasi_jabatan')->where('id_unit_kerja', $tukdana->id)->where('nama_jabatan', 'Guru Ahli Muda')
                ->update(['bezetting_riil' => 1, 'kebutuhan_abk' => 2, 'kuota_lowong' => 1, 'updated_at' => $now]);
        }
    }
};
