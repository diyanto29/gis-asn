<?php

namespace App\Services;

use App\Models\AsnMaster;
use App\Models\FormasiJabatan;
use App\Models\UnitKerja;
use Illuminate\Support\Collection;

/**
 * Class MutasiRuleService
 *
 * Layanan evaluasi aturan bisnis mutasi ASN (BKPSDM) & penyusunan skor 5 kriteria TOPSIS:
 *
 * ATURAN MUTLAK MUTASI DALAM INSTANSI (BY SYSTEM — POIN 1 s/d 3):
 * --------------------------------------------------------------------------
 * 1. Kesesuaian Jabatan (Matching):
 *    - Jabatan Fungsional : Wajib cocok persis (exact match) dengan Master/Nama Jabatan di unit tujuan.
 *    - Jabatan Pelaksana  : Wajib cocok berdasarkan Kelas Jabatan (misal Kelas 6 -> Kelas 6).
 * 2. Ketersediaan Formasi : Formasi cocok di unit tujuan wajib memiliki kuota_lowong > 0 (ABK - Bezetting > 0).
 * 3. Masa Jabatan Minimal : Masa jabatan PNS saat ini wajib >= 2 tahun (terhitung dari tgl_jabatan).
 *
 * PERTIMBANGAN HAK PREROGATIF PIMPINAN (POIN 4 — KRITERIA C5):
 * --------------------------------------------------------------------------
 * 4. Kebutuhan Pegawai Unit Kerja Saat Ini (Unit Asal):
 *    Persentase Keterisian = (Bezetting / ABK) * 100%
 *    - Lengkap : >= 100% (Bezetting >= ABK, skor = 3)
 *    - Cukup   : >= 50% dan < 100% (skor = 2)
 *    - Kurang  : < 50% (skor = 1)
 *    Selisih Lowong = Bezetting - ABK (contoh: Bezetting 10, ABK 12 -> Lowong -2).
 *
 * ATURAN MUTASI KELUAR INSTANSI (DINAMIS / DAPAT DIUBAH ADMIN):
 * --------------------------------------------------------------------------
 * - Masa kerja minimal keluar instansi default > 5 tahun (dapat dikonfigurasi oleh Admin).
 *
 * @package App\Services
 */
class MutasiRuleService
{
    private const SETTINGS_RELATIVE_PATH = 'app/mutasi_rules.json';

    /**
     * Mengambil aturan mutasi & subkriteria dinamis TOPSIS (C1 Jarak, C2 Masa Jabatan,
     * C3 Masa Kerja Keluar Daerah, C5/C4 Kebutuhan Pegawai Unit Saat Ini).
     */
    public static function getRules(): array
    {
        $defaults = [
            'min_masa_jabatan_tahun' => 2.0,
            'min_masa_kerja_keluar_tahun' => 5,
            'radius_terdekat_km' => 10.0,
            'jarak_dekat_max_km' => 5.0,
            'jarak_jauh_min_km' => 20.0,
            'unit_lengkap_min_pct' => 100.0,
            'unit_cukup_min_pct' => 50.0,
            'unit_lengkap_skor' => 3.0,
            'unit_cukup_skor' => 2.0,
            'unit_kurang_skor' => 1.0,
            // Subkriteria Mode 1 C2: Formasi Jabatan (Benefit)
            'formasi_pas_max_kuota' => 1,
            'formasi_cukup_max_kuota' => 3,
            'formasi_pas_skor' => 1.0,
            'formasi_cukup_skor' => 2.0,
            'formasi_banyak_skor' => 3.0,
            // Subkriteria Mode 1 C3: Kebutuhan Pegawai Unit Tujuan (Cost)
            'unit_tujuan_sangat_kurang_max_pct' => 50.0,
            'unit_tujuan_kurang_max_pct' => 75.0,
            'unit_tujuan_sangat_kurang_skor' => 1.0,
            'unit_tujuan_kurang_skor' => 2.0,
            'unit_tujuan_cukup_skor' => 3.0,
            // Subkriteria Mode 1 C4: Kesesuaian Wilayah (Benefit)
            'wilayah_m1_beda_kec_skor' => 1.0,
            'wilayah_m1_sama_kec_beda_desa_skor' => 2.0,
            'wilayah_m1_sama_kec_desa_skor' => 3.0,
            // Subkriteria Mode 2 C4: Wilayah PNS (Cost)
            'wilayah_m2_luar_kab_skor' => 1.0,
            'wilayah_m2_beda_kec_skor' => 2.0,
            'wilayah_m2_satu_kec_skor' => 3.0,
        ];

        $path = storage_path(self::SETTINGS_RELATIVE_PATH);
        if (!file_exists($path)) {
            return $defaults;
        }

        $decoded = json_decode((string)file_get_contents($path), true);
        if (!is_array($decoded)) {
            return $defaults;
        }

        return [
            'min_masa_jabatan_tahun' => max(0.0, (float)($decoded['min_masa_jabatan_tahun'] ?? $defaults['min_masa_jabatan_tahun'])),
            'min_masa_kerja_keluar_tahun' => max(1, (int)($decoded['min_masa_kerja_keluar_tahun'] ?? $defaults['min_masa_kerja_keluar_tahun'])),
            'radius_terdekat_km' => max(1.0, (float)($decoded['radius_terdekat_km'] ?? $defaults['radius_terdekat_km'])),
            'jarak_dekat_max_km' => max(0.5, (float)($decoded['jarak_dekat_max_km'] ?? $defaults['jarak_dekat_max_km'])),
            'jarak_jauh_min_km' => max(1.0, (float)($decoded['jarak_jauh_min_km'] ?? $defaults['jarak_jauh_min_km'])),
            'unit_lengkap_min_pct' => max(1.0, (float)($decoded['unit_lengkap_min_pct'] ?? $defaults['unit_lengkap_min_pct'])),
            'unit_cukup_min_pct' => max(1.0, (float)($decoded['unit_cukup_min_pct'] ?? $defaults['unit_cukup_min_pct'])),
            'unit_lengkap_skor' => max(0.1, (float)($decoded['unit_lengkap_skor'] ?? $defaults['unit_lengkap_skor'])),
            'unit_cukup_skor' => max(0.1, (float)($decoded['unit_cukup_skor'] ?? $defaults['unit_cukup_skor'])),
            'unit_kurang_skor' => max(0.1, (float)($decoded['unit_kurang_skor'] ?? $defaults['unit_kurang_skor'])),
            'formasi_pas_max_kuota' => max(1, (int)($decoded['formasi_pas_max_kuota'] ?? $defaults['formasi_pas_max_kuota'])),
            'formasi_cukup_max_kuota' => max(2, (int)($decoded['formasi_cukup_max_kuota'] ?? $defaults['formasi_cukup_max_kuota'])),
            'formasi_pas_skor' => max(0.1, (float)($decoded['formasi_pas_skor'] ?? $defaults['formasi_pas_skor'])),
            'formasi_cukup_skor' => max(0.1, (float)($decoded['formasi_cukup_skor'] ?? $defaults['formasi_cukup_skor'])),
            'formasi_banyak_skor' => max(0.1, (float)($decoded['formasi_banyak_skor'] ?? $defaults['formasi_banyak_skor'])),
            'unit_tujuan_sangat_kurang_max_pct' => max(1.0, (float)($decoded['unit_tujuan_sangat_kurang_max_pct'] ?? $defaults['unit_tujuan_sangat_kurang_max_pct'])),
            'unit_tujuan_kurang_max_pct' => max(1.0, (float)($decoded['unit_tujuan_kurang_max_pct'] ?? $defaults['unit_tujuan_kurang_max_pct'])),
            'unit_tujuan_sangat_kurang_skor' => max(0.1, (float)($decoded['unit_tujuan_sangat_kurang_skor'] ?? $defaults['unit_tujuan_sangat_kurang_skor'])),
            'unit_tujuan_kurang_skor' => max(0.1, (float)($decoded['unit_tujuan_kurang_skor'] ?? $defaults['unit_tujuan_kurang_skor'])),
            'unit_tujuan_cukup_skor' => max(0.1, (float)($decoded['unit_tujuan_cukup_skor'] ?? $defaults['unit_tujuan_cukup_skor'])),
            'wilayah_m1_beda_kec_skor' => max(0.1, (float)($decoded['wilayah_m1_beda_kec_skor'] ?? $defaults['wilayah_m1_beda_kec_skor'])),
            'wilayah_m1_sama_kec_beda_desa_skor' => max(0.1, (float)($decoded['wilayah_m1_sama_kec_beda_desa_skor'] ?? $defaults['wilayah_m1_sama_kec_beda_desa_skor'])),
            'wilayah_m1_sama_kec_desa_skor' => max(0.1, (float)($decoded['wilayah_m1_sama_kec_desa_skor'] ?? $defaults['wilayah_m1_sama_kec_desa_skor'])),
            'wilayah_m2_luar_kab_skor' => max(0.1, (float)($decoded['wilayah_m2_luar_kab_skor'] ?? $defaults['wilayah_m2_luar_kab_skor'])),
            'wilayah_m2_beda_kec_skor' => max(0.1, (float)($decoded['wilayah_m2_beda_kec_skor'] ?? $defaults['wilayah_m2_beda_kec_skor'])),
            'wilayah_m2_satu_kec_skor' => max(0.1, (float)($decoded['wilayah_m2_satu_kec_skor'] ?? $defaults['wilayah_m2_satu_kec_skor'])),
        ];
    }

    /**
     * Menyimpan perubahan aturan & subkriteria dinamis dari Admin BKPSDM (mendukung partial update).
     */
    public static function saveRules(float $minMasaJabatan, int $minMasaKerjaKeluar, array $extra = []): array
    {
        $current = self::getRules();
        $data = array_merge($current, $extra, [
            'min_masa_jabatan_tahun' => round(max(0.0, $minMasaJabatan), 1),
            'min_masa_kerja_keluar_tahun' => max(1, $minMasaKerjaKeluar),
        ]);

        $path = storage_path(self::SETTINGS_RELATIVE_PATH);
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT));

        return $data;
    }

    /**
     * Menghitung pecahan tahun kalender persis rumus Excel YEARFRAC(start, end, 1) (Actual/Actual).
     *
     * Menggunakan tanggal murni (Y-m-d) dengan presisi penuh (tanpa pembulatan 2 desimal
     * sebelum perhitungan TOPSIS) agar hasil Matriks R, Matriks Y, D+, D-, dan Vi
     * identik 100% dengan perhitungan manual Microsoft Excel.
     *
     * @param mixed $startDate Tanggal mulai (Carbon|DateTimeInterface|string)
     * @param string|null $endDateStr Tanggal acuan Y-m-d (default: hari ini)
     * @return float Pecahan tahun presisi penuh
     */
    public function hitungYearFracActualActual($startDate, ?string $endDateStr = null): float
    {
        if (!$startDate) {
            return 0.0;
        }

        try {
            $startStr = ($startDate instanceof \DateTimeInterface)
                ? $startDate->format('Y-m-d')
                : substr((string)$startDate, 0, 10);
            $start = new \DateTimeImmutable($startStr);
            $end = new \DateTimeImmutable($endDateStr ?? date('Y-m-d'));
        } catch (\Throwable $e) {
            return 0.0;
        }

        if ($end <= $start) {
            return 0.0;
        }

        $isLeap = static fn (int $y): bool => ($y % 4 === 0 && $y % 100 !== 0) || ($y % 400 === 0);

        $days = (int)$start->diff($end)->days;
        $y1 = (int)$start->format('Y');
        $y2 = (int)$end->format('Y');

        $isWithinOneYear = ($y1 === $y2) || (
            $y2 === $y1 + 1 && (
                (int)$end->format('n') < (int)$start->format('n') ||
                ((int)$end->format('n') === (int)$start->format('n') && (int)$end->format('j') <= (int)$start->format('j'))
            )
        );

        if ($isWithinOneYear) {
            if ($y1 === $y2) {
                $denom = $isLeap($y1) ? 366.0 : 365.0;
            } else {
                $feb29 = null;
                if ($isLeap($y1)) {
                    $feb29 = new \DateTimeImmutable("{$y1}-02-29");
                } elseif ($isLeap($y2)) {
                    $feb29 = new \DateTimeImmutable("{$y2}-02-29");
                }
                $denom = ($feb29 && $feb29 >= $start && $feb29 <= $end) ? 366.0 : 365.0;
            }
        } else {
            $totalDays = 0;
            for ($y = $y1; $y <= $y2; $y++) {
                $totalDays += $isLeap($y) ? 366 : 365;
            }
            $denom = $totalDays / ($y2 - $y1 + 1);
        }

        return max(0.0, $days / $denom);
    }

    /**
     * Menghitung Masa Jabatan PNS saat ini (dalam tahun, presisi penuh Excel YEARFRAC basis 1).
     *
     * @param AsnMaster $asn
     * @param string|null $cutOffDate Tanggal cut-off acuan format Y-m-d (default: hari ini)
     */
    public function hitungMasaJabatanTahun(AsnMaster $asn, ?string $cutOffDate = null): float
    {
        $tglJabatan = $asn->tgl_jabatan ?: $asn->tmt_kerja_unit;
        if (!$tglJabatan) {
            return 0.0;
        }

        return $this->hitungYearFracActualActual($tglJabatan, $cutOffDate);
    }

    /**
     * Menghitung Masa Kerja PNS sejak TMT CPNS (dalam tahun, presisi penuh Excel YEARFRAC basis 1).
     *
     * @param AsnMaster $asn
     * @param string|null $cutOffDate Tanggal cut-off acuan format Y-m-d (default: hari ini)
     */
    public function hitungMasaKerjaTahun(AsnMaster $asn, ?string $cutOffDate = null): float
    {
        if ($asn->tgl_cpns) {
            return $this->hitungYearFracActualActual($asn->tgl_cpns, $cutOffDate);
        }

        return (float)($asn->masa_kerja_tahun ?: $asn->masa_pengabdian_tahun);
    }

    /**
     * Mengevaluasi kondisi Kebutuhan Pegawai Unit Kerja Saat Ini (Unit Asal) — Kriteria Cost.
     *
     * FORMULASI MATEMATIS (OPSI A — COST BERBASIS SELISIH ABK & BEZETTING):
     * ---------------------------------------------------------------------
     *   selisih_abk = max(0, ABK - Bezetting)
     *   lowong      = Bezetting - ABK  (negatif = kekurangan pegawai, contoh: 10 - 12 = -2)
     *   persentase  = (Bezetting / ABK) * 100
     *
     * Semakin kecil / mendekati 0 nilai `selisih_abk`, unit kerja semakin terpenuhi
     * sehingga pegawai dari unit tersebut semakin diprioritaskan untuk mutasi (Atribut: COST).
     *
     * @param UnitKerja|null $unit
     * @param array<int, array{bezetting:int, abk:int}>|null $unitStatsCache Cache agregasi formasi per unit_id
     * @return array{bezetting:int, abk:int, lowong:int, selisih_abk:int, persentase:float, status:string, skor:float, badge_class:string}
     */
    public function evaluasiUnitAsal(?UnitKerja $unit, ?array $unitStatsCache = null): array
    {
        if (!$unit) {
            return [
                'bezetting' => 0,
                'abk' => 0,
                'lowong' => 0,
                'selisih_abk' => 0,
                'persentase' => 100.0,
                'status' => 'Lengkap',
                'skor' => 0.0,
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ];
        }

        if ($unitStatsCache !== null && isset($unitStatsCache[$unit->id])) {
            $bezetting = (int)$unitStatsCache[$unit->id]['bezetting'];
            $abk = (int)$unitStatsCache[$unit->id]['abk'];
        } else {
            $agg = FormasiJabatan::where('id_unit_kerja', $unit->id)
                ->selectRaw('COALESCE(SUM(bezetting_riil), 0) as total_bezetting, COALESCE(SUM(kebutuhan_abk), 0) as total_abk')
                ->first();
            $bezetting = (int)($agg->total_bezetting ?? 0);
            $abk = (int)($agg->total_abk ?? 0);

            if ($abk === 0 && ($unit->kebutuhan_abk > 0 || $unit->bezetting_saat_ini > 0)) {
                $bezetting = (int)$unit->bezetting_saat_ini;
                $abk = (int)$unit->kebutuhan_abk;
            }
        }

        // Langkah 1: Hitung selisih kekurangan pegawai terhadap ABK (Cost: mendekati 0 = prioritas tertinggi)
        $rules = self::getRules();
        $lowong = $bezetting - $abk;
        $selisihAbk = max(0, $abk - $bezetting);
        $persentase = $abk > 0 ? round(($bezetting / $abk) * 100, 1) : 100.0;

        // Langkah 2: Klasifikasi label status visual untuk informasi pendukung di UI
        if ($selisihAbk === 0 || $persentase >= $rules['unit_lengkap_min_pct']) {
            $status = 'Lengkap';
            $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
        } elseif ($persentase >= $rules['unit_cukup_min_pct']) {
            $status = 'Cukup';
            $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
        } else {
            $status = 'Kurang';
            $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
        }

        // Langkah 3: Nilai kriteria TOPSIS (Cost) = selisih_abk (semakin kecil / mendekati 0 semakin diprioritaskan)
        return [
            'bezetting' => $bezetting,
            'abk' => $abk,
            'lowong' => $lowong,
            'selisih_abk' => $selisihAbk,
            'persentase' => $persentase,
            'status' => $status,
            'skor' => (float)$selisihAbk,
            'badge_class' => $badgeClass,
        ];
    }

    /**
     * Mengambil agregasi Bezetting & ABK seluruh unit kerja dalam 1 query agar cepat.
     *
     * @return array<int, array{bezetting:int, abk:int}>
     */
    public function getAllUnitStats(): array
    {
        $rows = FormasiJabatan::selectRaw('id_unit_kerja, COALESCE(SUM(bezetting_riil), 0) as total_bezetting, COALESCE(SUM(kebutuhan_abk), 0) as total_abk')
            ->groupBy('id_unit_kerja')
            ->get();

        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r->id_unit_kerja] = [
                'bezetting' => (int)$r->total_bezetting,
                'abk' => (int)$r->total_abk,
            ];
        }

        return $map;
    }

    /**
     * Memetakan string tingkat/kualifikasi pendidikan ke level numerik standar (1 s/d 9).
     *
     * Level Pendidikan:
     *   1 = SD, 2 = SMP/SLTP, 3 = SMA/SLTA/SMK/STM/SMEA,
     *   4 = D-I, 5 = D-II, 6 = D-III, 7 = D-IV/S-1/Profesi, 8 = S-2, 9 = S-3.
     *
     * Jika string kualifikasi memuat beberapa pilihan (misal "D-III / S-1 ..."),
     * mengembalikan level MINIMUM yang dipersyaratkan jabatan ($mode = 'min'),
     * sedangkan untuk profil ASN mengembalikan level TERTINGGI ($mode = 'max').
     */
    public function deteksiLevelPendidikan(?string $teks, string $mode = 'max'): int
    {
        $str = strtoupper(trim((string)$teks));
        if ($str === '') {
            return 0;
        }

        $patterns = [
            9 => '/\b(S-?3|DOKTOR|STRATA\s*3)\b/',
            8 => '/\b(S-?2|MAGISTER|PASCASARJANA|STRATA\s*2)\b/',
            7 => '/\b(S-?1|D-?IV|D4|DIPLOMA\s*IV|SARJANA(?!\s*MUDA)|PROFESI|NERS|DOKTER|APOTEKER)\b/',
            6 => '/\b(D-?III|D3|DIPLOMA\s*III|SARJANA\s*MUDA)\b/',
            5 => '/\b(D-?II|A-?II|D2|DIPLOMA\s*II)\b/',
            4 => '/\b(D-?I|D1|DIPLOMA\s*I)\b/',
            3 => '/\b(SLTA|SMA|SMU|SMK|STM|SMEA|PAKET\s*C|SEKOLAH\s*MENENGAH\s*ATAS)\b/',
            2 => '/\b(SLTP|SMP|MTS)\b/',
            1 => '/\b(SD|SEKOLAH\s*DASAR)\b/',
        ];

        $matched = [];
        foreach ($patterns as $level => $regex) {
            if (preg_match($regex, $str)) {
                $matched[] = $level;
            }
        }

        if (empty($matched)) {
            return 0;
        }

        return $mode === 'min' ? min($matched) : max($matched);
    }

    /**
     * Menghasilkan deskripsi ringkas aturan matching jabatan yang aktif untuk seorang ASN.
     */
    public function deskripsiAturanMatch(AsnMaster $asn): string
    {
        $jenis = strtolower(trim((string)$asn->jenis_jabatan));
        if ($jenis === 'pelaksana') {
            $kls = $asn->masterJabatan?->kelas_jabatan ?? '-';
            $pend = $asn->tingkat_pendidikan ?: ($asn->pendidikan_terakhir ?: '-');
            return "Jabatan Pelaksana (Kelas {$kls}, Pend. {$pend}) — Fleksibel (Sama/Turun/Naik dengan Tingkat Pendidikan Sesuai)";
        }

        $jenjang = $asn->masterJabatan?->jenjang_jabatan;
        $labelJenjang = $jenjang ? " — Jenjang {$jenjang}" : '';
        return "Jabatan Fungsional — Wajib Sama Nama Jabatan ({$asn->jabatan}){$labelJenjang}";
    }

    /**
     * Mencari formasi terbuka (kuota_lowong > 0) yang COCOK untuk seorang PNS.
     *
     * Aturan Matching Mutlak (Poin 1 & 2):
     * - Jabatan Fungsional : Wajib sama NAMA JABATAN dan JENJANG JABATAN + kuota_lowong > 0.
     * - Jabatan Pelaksana  : Fleksibel pada jabatan pelaksana (kelas jabatan bisa sama, turun, atau naik),
     *                        NAMUN jika NAIK kelas jabatan maka tingkat pendidikan PNS wajib sesuai
     *                        dengan kualifikasi pendidikan jabatan tujuan + kuota_lowong > 0.
     *
     * @param AsnMaster $asn
     * @param Collection<int, FormasiJabatan> $openFormasis Formasi terbuka (harus sudah eager-load masterJabatan)
     * @return Collection<int, FormasiJabatan>
     */
    public function cariFormasiCocok(AsnMaster $asn, Collection $openFormasis): Collection
    {
        $jenisAsn = strtolower(trim((string)$asn->jenis_jabatan));
        $kelasAsn = $asn->masterJabatan?->kelas_jabatan;
        $namaJabatanAsn = strtolower(trim((string)$asn->jabatan));
        $jenjangAsn = strtolower(trim((string)($asn->masterJabatan?->jenjang_jabatan ?? '')));

        $eduAsn = max(
            $this->deteksiLevelPendidikan($asn->tingkat_pendidikan, 'max'),
            $this->deteksiLevelPendidikan($asn->pendidikan_terakhir, 'max')
        );

        return $openFormasis->filter(function (FormasiJabatan $f) use ($asn, $jenisAsn, $kelasAsn, $namaJabatanAsn, $jenjangAsn, $eduAsn) {
            if ((int)$f->kuota_lowong <= 0) {
                return false;
            }

            $jenisFormasi = strtolower(trim((string)($f->jenis_jabatan ?: ($f->masterJabatan?->jenis_jabatan ?? ''))));

            // -----------------------------------------------------------------
            // JABATAN PELAKSANA: Fleksibel (Sama / Turun / Naik + Pendidikan Sesuai)
            // -----------------------------------------------------------------
            if ($jenisAsn === 'pelaksana') {
                if ($jenisFormasi !== 'pelaksana') {
                    return false;
                }

                $kelasFormasi = $f->masterJabatan?->kelas_jabatan;

                // Level pendidikan minimum yang dipersyaratkan formasi tujuan
                $kualifFormasi = trim((string)($f->kualifikasi_pendidikan ?: ($f->masterJabatan?->kualifikasi_pendidikan ?? '')));
                $eduFormasiMin = $this->deteksiLevelPendidikan($kualifFormasi, 'min');

                if ($kelasAsn !== null && $kelasFormasi !== null) {
                    // Sama atau Turun kelas jabatan: diperbolehkan langsung (fleksibel)
                    if ((int)$kelasFormasi <= (int)$kelasAsn) {
                        return true;
                    }

                    // Naik kelas jabatan: tingkat pendidikan PNS wajib memenuhi kualifikasi jabatan tujuan
                    if ($eduFormasiMin > 0 && $eduAsn > 0) {
                        return $eduAsn >= $eduFormasiMin;
                    }

                    // Jika data kualifikasi belum terisi, tidak boleh naik tanpa verifikasi pendidikan
                    return false;
                }

                // Fallback jika kelas jabatan tidak tersedia: pastikan pendidikan sesuai
                if ($eduFormasiMin > 0 && $eduAsn > 0) {
                    return $eduAsn >= $eduFormasiMin;
                }

                return ($asn->id_master_jabatan && (int)$f->id_master_jabatan === (int)$asn->id_master_jabatan)
                    || strtolower(trim((string)$f->nama_jabatan)) === $namaJabatanAsn;
            }

            // -----------------------------------------------------------------
            // JABATAN FUNGSIONAL: Wajib SAMA Nama Jabatan DAN Jenjang Jabatan
            // -----------------------------------------------------------------
            if ($jenisFormasi !== '' && $jenisFormasi !== 'fungsional') {
                return false;
            }

            $namaFormasi = strtolower(trim((string)($f->nama_jabatan ?: ($f->masterJabatan?->nama_jabatan ?? ''))));
            $jenjangFormasi = strtolower(trim((string)($f->jenjang_jabatan ?: ($f->masterJabatan?->jenjang_jabatan ?? ''))));

            if ($asn->id_master_jabatan && $f->id_master_jabatan && (int)$f->id_master_jabatan === (int)$asn->id_master_jabatan) {
                return true;
            }

            $namaSama = ($namaFormasi !== '' && $namaFormasi === $namaJabatanAsn);
            $jenjangSama = ($jenjangAsn === '' || $jenjangFormasi === '' || $jenjangFormasi === $jenjangAsn);

            return $namaSama && $jenjangSama;
        })->values();
    }

    /**
     * Mengevaluasi status & skor Formasi Jabatan (Kriteria C4) pada suatu unit kerja tujuan
     * TANPA menyembunyikan unit yang formasinya penuh/tidak tersedia.
     *
     * Skor C4:
     * - 2.0 : Formasi cocok ADA & TERSEDIA (kuota_lowong > 0)
     * - 1.0 : Formasi cocok ADA namun PENUH (kuota_lowong = 0)
     * - 0.0 : Tidak ada formasi yang cocok pada unit tersebut
     *
     * @return array{status:string, skor:float, kuota_cocok:int, labels:array<int,string>, badge_class:string}
     */
    public function evaluasiFormasiUnitTujuan(AsnMaster $asn, Collection $unitFormasis): array
    {
        // 1. Cek formasi yang cocok & tersedia (kuota_lowong > 0)
        $openMatches = $this->cariFormasiCocok($asn, $unitFormasis);
        if ($openMatches->isNotEmpty()) {
            $kuota = (int)$openMatches->sum('kuota_lowong');
            $labels = $openMatches->map(function ($f) {
                $kls = $f->masterJabatan?->kelas_jabatan ? " [Kls {$f->masterJabatan->kelas_jabatan}]" : '';
                return "{$f->nama_jabatan}{$kls} ({$f->kuota_lowong} lowong)";
            })->values()->toArray();

            $rules = self::getRules();
            $pasMax = (int)$rules['formasi_pas_max_kuota'];
            $cukupMax = max($pasMax + 1, (int)$rules['formasi_cukup_max_kuota']);

            if ($kuota <= $pasMax) {
                $skorExcel = (float)$rules['formasi_pas_skor'];
                $kategoriSkor = 'Pas';
            } elseif ($kuota <= $cukupMax) {
                $skorExcel = (float)$rules['formasi_cukup_skor'];
                $kategoriSkor = 'Cukup';
            } else {
                $skorExcel = (float)$rules['formasi_banyak_skor'];
                $kategoriSkor = 'Tersedia Banyak';
            }

            return [
                'status' => 'Tersedia',
                'skor' => $skorExcel,
                'kategori_skor' => $kategoriSkor,
                'kuota_cocok' => $kuota,
                'labels' => $labels,
                'badge_class' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ];
        }

        // 2. Cek apakah jabatan cocok ada pada unit ini tetapi kuota sudah penuh (kuota_lowong == 0)
        $simulatedOpen = $unitFormasis->map(function (FormasiJabatan $f) {
            $clone = clone $f;
            $clone->kuota_lowong = 1;
            return $clone;
        });
        $fullMatches = $this->cariFormasiCocok($asn, $simulatedOpen);
        if ($fullMatches->isNotEmpty()) {
            $labels = $fullMatches->map(function ($f) {
                $kls = $f->masterJabatan?->kelas_jabatan ? " [Kls {$f->masterJabatan->kelas_jabatan}]" : '';
                return "{$f->nama_jabatan}{$kls} (Penuh)";
            })->values()->toArray();

            return [
                'status' => 'Penuh',
                'skor' => 1.0,
                'kategori_skor' => 'Penuh',
                'kuota_cocok' => 0,
                'labels' => $labels,
                'badge_class' => 'bg-amber-50 text-amber-700 border-amber-200',
            ];
        }

        // 3. Tidak ada formasi yang cocok pada unit ini
        return [
            'status' => 'Tidak Tersedia',
            'skor' => 0.0,
            'kategori_skor' => 'Tidak Tersedia',
            'kuota_cocok' => 0,
            'labels' => [],
            'badge_class' => 'bg-slate-100 text-slate-600 border-slate-200',
        ];
    }

    /**
     * Mengevaluasi Kebutuhan Pegawai Unit Kerja Tujuan (Kriteria C3 Mode 1 — Atribut COST).
     *
     * FORMULASI EXCEL ACUAN (TOPSIS_Rekomendasi_PNS_Mencari_unit_Kerja_revisi.xlsx):
     *   persentase = Bezetting / ABK
     *   - <= 50% (0.50) : Sangat Kurang -> Skor 1 (paling diprioritaskan menerima mutasi masuk)
     *   - <= 75% (0.75) : Kurang        -> Skor 2
     *   - >  75%        : Cukup         -> Skor 3
     *
     * @param UnitKerja $unit
     * @param array<int, array{bezetting:int, abk:int}>|null $unitStatsCache
     * @return array{bezetting:int, abk:int, persentase:float, status:string, skor:float, badge_class:string}
     */
    public function evaluasiKebutuhanUnitTujuan(UnitKerja $unit, ?array $unitStatsCache = null): array
    {
        if ($unitStatsCache !== null && isset($unitStatsCache[$unit->id])) {
            $bezetting = (int)$unitStatsCache[$unit->id]['bezetting'];
            $abk = (int)$unitStatsCache[$unit->id]['abk'];
        } else {
            $agg = FormasiJabatan::where('id_unit_kerja', $unit->id)
                ->selectRaw('COALESCE(SUM(bezetting_riil), 0) as total_bezetting, COALESCE(SUM(kebutuhan_abk), 0) as total_abk')
                ->first();
            $bezetting = (int)($agg->total_bezetting ?? 0);
            $abk = (int)($agg->total_abk ?? 0);

            if ($abk === 0 && ($unit->kebutuhan_abk > 0 || $unit->bezetting_saat_ini > 0)) {
                $bezetting = (int)$unit->bezetting_saat_ini;
                $abk = (int)$unit->kebutuhan_abk;
            }
        }

        $rules = self::getRules();
        $rasio = $abk > 0 ? ($bezetting / $abk) : 1.0;
        $persentase = round($rasio * 100, 1);
        $sangatKurangMax = ((float)$rules['unit_tujuan_sangat_kurang_max_pct']) / 100.0;
        $kurangMax = max($sangatKurangMax, ((float)$rules['unit_tujuan_kurang_max_pct']) / 100.0);

        if ($rasio <= $sangatKurangMax + 1e-9) {
            $skor = (float)$rules['unit_tujuan_sangat_kurang_skor'];
            $status = 'Sangat Kurang';
            $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
        } elseif ($rasio <= $kurangMax + 1e-9) {
            $skor = (float)$rules['unit_tujuan_kurang_skor'];
            $status = 'Kurang';
            $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
        } else {
            $skor = (float)$rules['unit_tujuan_cukup_skor'];
            $status = 'Cukup';
            $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
        }

        return [
            'bezetting' => $bezetting,
            'abk' => $abk,
            'persentase' => $persentase,
            'status' => $status,
            'skor' => $skor,
            'badge_class' => $badgeClass,
        ];
    }

    /**
     * Mengevaluasi Kesesuaian Wilayah antara domisili PNS dan Unit Kerja Tujuan (Kriteria C4 Mode 1 — Atribut BENEFIT).
     *
     * FORMULASI EXCEL ACUAN (=IF(KecUnit<>KecPNS, 1, IF(DesaUnit<>DesaPNS, 2, 3))):
     *   - Beda Kecamatan                         -> Skor 1
     *   - Kecamatan Sama, Kelurahan/Desa Beda    -> Skor 2
     *   - Kecamatan dan Kelurahan/Desa Sama      -> Skor 3
     *
     * @return array{skor:float, label:string, unit_kec:string, unit_desa:string, asn_kec:string, asn_desa:string, badge_class:string}
     */
    public function evaluasiKesesuaianWilayah(AsnMaster $asn, UnitKerja $unit): array
    {
        $norm = static function (?string $str): string {
            if (!$str) {
                return '';
            }
            $s = mb_strtolower(trim($str));
            $s = preg_replace('/^(kec\.?|kecamatan|kel\.?\/desa|kel\.?|kelurahan|desa|ds\.?)\s+/i', '', $s);
            return trim(preg_replace('/\s+/', ' ', $s));
        };

        $asnKec = $norm($asn->kecamatan);
        $asnDesa = $norm($asn->kelurahan_desa);

        // Fallback parse desa/kecamatan dari alamat_detail PNS jika kolom terpisah kosong
        if ((!$asnKec || !$asnDesa) && !empty($asn->alamat_detail)) {
            if (!$asnDesa && preg_match('/(?:kel\.?\/desa|kelurahan|desa)\s+([^,]+)/i', $asn->alamat_detail, $m)) {
                $asnDesa = $norm($m[1]);
            }
            if (!$asnKec && preg_match('/(?:kec\.?|kecamatan)\s+([^,]+)/i', $asn->alamat_detail, $m)) {
                $asnKec = $norm($m[1]);
            }
        }

        $unitKec = $norm($unit->kecamatan);
        $unitDesa = $norm($unit->kelurahan_desa);

        // Fallback parse dari alamat_kantor unit jika kolom kecamatan/kelurahan_desa belum diisi
        if ((!$unitKec || !$unitDesa) && !empty($unit->alamat_kantor)) {
            $parts = array_values(array_filter(array_map('trim', explode(',', $unit->alamat_kantor))));
            if (count($parts) >= 4) {
                if (!$unitKec) {
                    $unitKec = $norm($parts[count($parts) - 3]);
                }
                if (!$unitDesa) {
                    $unitDesa = $norm($parts[count($parts) - 4]);
                }
            } elseif (!$unitKec && preg_match('/(?:kec\.?|kecamatan)\s+([^,]+)/i', $unit->alamat_kantor, $m)) {
                $unitKec = $norm($m[1]);
            }
        }

        $rules = self::getRules();
        if ($asnKec !== '' && $unitKec !== '' && $asnKec === $unitKec) {
            if ($asnDesa !== '' && $unitDesa !== '' && $asnDesa === $unitDesa) {
                $skor = (float)$rules['wilayah_m1_sama_kec_desa_skor'];
                $label = 'Kecamatan & Desa Sama';
                $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
            } else {
                $skor = (float)$rules['wilayah_m1_sama_kec_beda_desa_skor'];
                $label = 'Kecamatan Sama, Desa Beda';
                $badgeClass = 'bg-blue-50 text-blue-700 border-blue-200';
            }
        } else {
            $skor = (float)$rules['wilayah_m1_beda_kec_skor'];
            $label = 'Beda Kecamatan';
            $badgeClass = 'bg-slate-100 text-slate-600 border-slate-200';
        }

        return [
            'skor' => $skor,
            'label' => $label,
            'unit_kec' => $unit->kecamatan ?: ($unitKec ? ucwords($unitKec) : '-'),
            'unit_desa' => $unit->kelurahan_desa ?: ($unitDesa ? ucwords($unitDesa) : '-'),
            'asn_kec' => $asn->kecamatan ?: ($asnKec ? ucwords($asnKec) : '-'),
            'asn_desa' => $asn->kelurahan_desa ?: ($asnDesa ? ucwords($asnDesa) : '-'),
            'badge_class' => $badgeClass,
        ];
    }

    /**
     * Mengevaluasi Wilayah domisili PNS terhadap Unit Kerja saat ini (Kriteria C4 Mode 2 — Atribut COST).
     *
     * FORMULASI EXCEL ACUAN ("TOPSIS_Rekomendasi BKPSDM_XYZ mencari PNS (2).xlsx"):
     *   - Di luar Kabupaten (Kab/Kota PNS != Kab/Kota Unit)  -> Skor 1 (paling diprioritaskan mutasi keluar)
     *   - Beda Kecamatan    (Kab sama, Kecamatan berbeda)    -> Skor 2
     *   - Masih Satu Kecamatan (Kab & Kecamatan sama)        -> Skor 3 (paling tidak prioritas mutasi keluar)
     *
     * @return array{skor:float, label:string, asn_kab:string, asn_kec:string, unit_kab:string, unit_kec:string, badge_class:string}
     */
    public function evaluasiWilayahMode2(AsnMaster $asn, UnitKerja $unit): array
    {
        $normKab = static function (?string $str): string {
            if (!$str) {
                return '';
            }
            $s = mb_strtolower(trim($str));
            $s = preg_replace('/^(kab\.?|kabupaten|kota)\s+/i', '', $s);
            return trim(preg_replace('/\s+/', ' ', $s));
        };

        $normKec = static function (?string $str): string {
            if (!$str) {
                return '';
            }
            $s = mb_strtolower(trim($str));
            $s = preg_replace('/^(kec\.?|kecamatan)\s+/i', '', $s);
            return trim(preg_replace('/\s+/', ' ', $s));
        };

        $asnKab = $normKab($asn->kabupaten_kota);
        $asnKec = $normKec($asn->kecamatan);

        $unitKab = $normKab($unit->kabupaten_kota);
        $unitKec = $normKec($unit->kecamatan);

        if (!$unitKab && !empty($unit->alamat_kantor)) {
            if (preg_match('/(?:kabupaten|kab\.?|kota)\s+([^,]+)/i', $unit->alamat_kantor, $m)) {
                $unitKab = $normKab($m[1]);
            }
        }
        if (!$unitKab) {
            $unitKab = 'indramayu';
        }

        if (!$unitKec && !empty($unit->alamat_kantor)) {
            if (preg_match('/(?:kec\.?|kecamatan)\s+([^,]+)/i', $unit->alamat_kantor, $m)) {
                $unitKec = $normKec($m[1]);
            }
        }
        if (!$unitKec) {
            $unitKec = 'indramayu';
        }

        $rules = self::getRules();
        if ($asnKab !== '' && $asnKab !== $unitKab) {
            $skor = (float)$rules['wilayah_m2_luar_kab_skor'];
            $label = 'Di luar Kabupaten';
            $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
        } elseif ($asnKec !== '' && $asnKec === $unitKec) {
            $skor = (float)$rules['wilayah_m2_satu_kec_skor'];
            $label = 'Satu Kecamatan';
            $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
        } else {
            $skor = (float)$rules['wilayah_m2_beda_kec_skor'];
            $label = 'Beda Kecamatan';
            $badgeClass = 'bg-amber-50 text-amber-700 border-amber-200';
        }

        return [
            'skor' => $skor,
            'label' => $label,
            'asn_kab' => $asn->kabupaten_kota ?: ($asnKab ? ucwords($asnKab) : '-'),
            'asn_kec' => $asn->kecamatan ?: ($asnKec ? ucwords($asnKec) : '-'),
            'unit_kab' => $unit->kabupaten_kota ?: ucwords($unitKab),
            'unit_kec' => $unit->kecamatan ?: ucwords($unitKec),
            'badge_class' => $badgeClass,
        ];
    }

    /**
     * Mengecek syarat mutlak masa jabatan (>= min_masa_jabatan_tahun) & masa kerja keluar instansi
     * pada tanggal cut-off acuan yang dipilih (default: hari ini).
     *
     * @param AsnMaster $asn
     * @param string|null $cutOffDate Tanggal cut-off acuan format Y-m-d
     */
    public function cekKelayakanAsn(AsnMaster $asn, ?string $cutOffDate = null): array
    {
        $rules = self::getRules();
        $effectiveDate = ($cutOffDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $cutOffDate))
            ? $cutOffDate
            : date('Y-m-d');
        $masaJabatan = $this->hitungMasaJabatanTahun($asn, $effectiveDate);
        $masaKerja = $this->hitungMasaKerjaTahun($asn, $effectiveDate);

        $masaJabatanOk = $masaJabatan >= $rules['min_masa_jabatan_tahun'];
        $masaKerjaKeluarOk = $masaKerja >= $rules['min_masa_kerja_keluar_tahun'];

        return [
            'tanggal_cutoff' => $effectiveDate,
            'masa_jabatan_tahun' => $masaJabatan,
            'masa_kerja_tahun' => $masaKerja,
            'min_masa_jabatan_tahun' => $rules['min_masa_jabatan_tahun'],
            'min_masa_kerja_keluar_tahun' => $rules['min_masa_kerja_keluar_tahun'],
            'masa_jabatan_ok' => $masaJabatanOk,
            'masa_kerja_keluar_ok' => $masaKerjaKeluarOk,
            'alasan_tidak_layak' => !$masaJabatanOk
                ? "Masa jabatan per {$effectiveDate} (" . number_format($masaJabatan, 2) . " tahun) belum memenuhi syarat mutlak minimal {$rules['min_masa_jabatan_tahun']} tahun."
                : null,
        ];
    }
}
