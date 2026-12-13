<?php

namespace App\Http\Controllers;

use App\Models\AsnMaster;
use App\Models\FormasiJabatan;
use App\Models\RekomendasiMutasi;
use App\Models\RiwayatTopsis;
use App\Models\TopsisKriteria;
use App\Models\UnitKerja;
use App\Services\HaversineService;
use App\Services\MutasiRuleService;
use App\Services\OsrmService;
use App\Services\TopsisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class TopsisController extends Controller
{
    public function __construct(
        protected HaversineService $haversine,
        protected OsrmService $osrm,
        protected TopsisService $topsis,
        protected MutasiRuleService $mutasiRule
    ) {}

    /**
     * Halaman Utama 1-Pintu Menu SPK TOPSIS:
     * - Mode 1: PNS -> Dinas (5 Kriteria)
     * - Mode 2: Dinas -> PNS (4 Kriteria)
     * - Tab 3 : Riwayat & Laporan TOPSIS (PDF / Excel)
     */
    public function index(Request $request): View
    {
        $activeMode = $request->get('mode', 'dinas_to_pns');
        if (!in_array($activeMode, ['dinas_to_pns', 'pns_to_dinas', 'riwayat'], true)) {
            $activeMode = 'dinas_to_pns';
        }

        $hasRiwayatTable = Schema::hasTable('riwayat_topsis');
        $riwayatTopsisCount = $hasRiwayatTable ? RiwayatTopsis::count() : 0;

        if ($activeMode === 'riwayat') {
            $riwayatTopsisList = $hasRiwayatTable
                ? RiwayatTopsis::with('user')->latest()->get()
                : collect();

            return view('topsis.index', [
                'activeMode' => 'riwayat',
                'riwayatTopsisList' => $riwayatTopsisList,
                'riwayatTopsisCount' => $riwayatTopsisCount,
                'selectedAsn' => null,
                'selectedUnit' => null,
                'ranked' => [],
            ]);
        }

        $data = $activeMode === 'dinas_to_pns'
            ? $this->buildDinasToPnsData($request)
            : $this->buildPnsToDinasData($request);

        return view('topsis.index', array_merge([
            'activeMode' => $activeMode,
            'riwayatTopsisCount' => $riwayatTopsisCount,
        ], $data));
    }

    /**
     * Backward-compatible route untuk Mode 1 (PNS to Dinas) -> render di halaman 1-pintu SPK.
     */
    public function pnsToDinas(Request $request): View
    {
        $request->merge(['mode' => 'pns_to_dinas']);
        return $this->index($request);
    }

    /**
     * Backward-compatible route untuk Mode 2 (Dinas to PNS) -> render di halaman 1-pintu SPK.
     */
    public function dinasToPns(Request $request): View
    {
        $request->merge(['mode' => 'dinas_to_pns']);
        return $this->index($request);
    }

    /**
     * Memvalidasi & mengambil tanggal cut-off acuan perhitungan Masa Jabatan & Masa Kerja (Y-m-d).
     */
    protected function resolveCutOffDate(Request $request): string
    {
        $raw = trim((string)$request->input('tanggal_cutoff', ''));
        if ($raw !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $raw);
            if ($dt && $dt->format('Y-m-d') === $raw) {
                return $raw;
            }
        }

        return date('Y-m-d');
    }

    /**
     * =========================================================================
     * BUILDER MODE 1: REKOMENDASI SPK "PNS TO DINAS" (4 KRITERIA)
     * =========================================================================
     */
    protected function buildPnsToDinasData(Request $request): array
    {
        $asnList = AsnMaster::with(['unitSaatIni', 'masterJabatan'])->orderBy('nama')->get();
        $selectedAsnId = $request->get('asn_id');
        $cutOffDate = $this->resolveCutOffDate($request);

        $kriteriaModels = TopsisKriteria::where('kategori_mode', 'pns_to_dinas')
            ->where('is_active', true)
            ->orderBy('kode_kriteria')
            ->get();

        $selectedAsn = null;
        $topsisResult = null;
        $ranked = [];
        $kelayakan = null;
        $unitAsalEval = null;
        $filterSummary = null;
        $alternativesList = [];
        $rules = MutasiRuleService::getRules();
        $defaultRadiusKm = (float)($rules['radius_terdekat_km'] ?? 10.0);
        // Default 'all' agar seluruh unit dengan formasi cocok tampil utuh seperti acuan Excel Mode 1
        $radiusParam = $request->get('radius', 'all');

        if ($selectedAsnId) {
            $selectedAsn = AsnMaster::with(['unitSaatIni', 'masterJabatan', 'formasiJabatan'])->findOrFail($selectedAsnId);

            $unitStats = $this->mutasiRule->getAllUnitStats();
            $kelayakan = $this->mutasiRule->cekKelayakanAsn($selectedAsn, $cutOffDate);
            $unitAsalEval = $this->mutasiRule->evaluasiUnitAsal($selectedAsn->unitSaatIni, $unitStats);

            // Ambil SEMUA Unit Kerja tujuan selain unit saat ini beserta seluruh formasinya
            $allCandidateUnits = UnitKerja::with(['formasiJabatan.masterJabatan'])
                ->where('id', '!=', $selectedAsn->id_unit_saat_ini)
                ->whereNotNull('kantor_lat')
                ->whereNotNull('kantor_lng')
                ->get();

            // STRICT FILTER: Evaluasi formasi terlebih dahulu agar request OSRM hanya untuk unit yang cocok & tersedia
            $matchingRaw = $allCandidateUnits->map(function ($unit) use ($selectedAsn) {
                $formasiEval = $this->mutasiRule->evaluasiFormasiUnitTujuan($selectedAsn, $unit->formasiJabatan);
                return [
                    'unit' => $unit,
                    'formasi_eval' => $formasiEval,
                ];
            })->filter(function ($row) {
                return ($row['formasi_eval']['status'] ?? '') === 'Tersedia';
            })->values();

            // Hitung jarak rute jalan raya riil via OSRM secara paralel (dengan cache 30 hari & fallback Haversine)
            $osrmPairs = [];
            foreach ($matchingRaw as $row) {
                $u = $row['unit'];
                $osrmPairs[$u->id] = [
                    'lat1' => (float)$selectedAsn->domisili_lat,
                    'lng1' => (float)$selectedAsn->domisili_lng,
                    'lat2' => (float)$u->kantor_lat,
                    'lng2' => (float)$u->kantor_lng,
                ];
            }
            $osrmRoutes = $this->osrm->calculateBatchRoutes($osrmPairs);

            $matchingUnits = $matchingRaw->map(function ($row) use ($osrmRoutes) {
                $u = $row['unit'];
                $route = $osrmRoutes[$u->id] ?? null;
                return [
                    'unit' => $u,
                    'jarak' => (float)($route['jarak_km'] ?? 0.0),
                    'durasi_menit' => $route['durasi_menit'] ?? null,
                    'sumber_jarak' => $route['sumber'] ?? 'osrm',
                    'haversine_km' => (float)($route['haversine_km'] ?? 0.0),
                    'formasi_eval' => $row['formasi_eval'],
                ];
            })->sortBy('jarak')->values();

            // Jika filter radius aktif, prioritaskan yang berada dalam radius; jika tidak ada yang masuk radius,
            // fallback tampilkan seluruh unit yang memiliki formasi sesuai (tanpa memunculkan unit yang tidak sesuai).
            $isAllRadius = ($radiusParam === 'all');
            $activeRadiusKm = $isAllRadius ? null : max(1.0, (float)$radiusParam);
            $fallbackUsed = false;

            if ($isAllRadius) {
                $filteredUnits = $matchingUnits;
            } else {
                $filteredUnits = $matchingUnits->filter(function ($row) use ($activeRadiusKm) {
                    return $row['jarak'] <= $activeRadiusKm;
                })->values();

                // Jika tidak ada unit berformasi cocok di dalam radius, tampilkan semua unit berformasi cocok
                if ($filteredUnits->isEmpty() && $matchingUnits->isNotEmpty()) {
                    $filteredUnits = $matchingUnits;
                    $fallbackUsed = true;
                }
            }

            $alternatives = [];
            $unitDetails = [];
            $unitTersediaCount = 0;

            foreach ($filteredUnits as $row) {
                $unit = $row['unit'];
                $jarakBaru = (float)$row['jarak'];
                $formasiEval = $row['formasi_eval'];
                $kebutuhanTujuanEval = $this->mutasiRule->evaluasiKebutuhanUnitTujuan($unit, $unitStats);
                $wilayahEval = $this->mutasiRule->evaluasiKesesuaianWilayah($selectedAsn, $unit);

                $jarakLama = (float)($selectedAsn->jarak_ke_kantor_km ?: 15.0);
                $hematJarak = round(max(0, $jarakLama - $jarakBaru), 2);

                if ($formasiEval['status'] === 'Tersedia') {
                    $unitTersediaCount++;
                }

                $unitKey = 'unit_' . $unit->id;
                $alternatives[$unitKey] = [
                    'id' => $unit->id,
                    'label_alt' => $unit->nama_unit,
                    'nama_unit' => $unit->nama_unit,
                    'jarak_baru_km' => $jarakBaru,
                    'haversine_km' => (float)($row['haversine_km'] ?? 0.0),
                    'durasi_menit' => $row['durasi_menit'] ?? null,
                    'sumber_jarak' => $row['sumber_jarak'] ?? 'osrm',
                    'hemat_jarak_km' => $hematJarak,
                    'kuota_cocok' => $formasiEval['kuota_cocok'],
                    'formasi_cocok' => $formasiEval['labels'],
                    'formasi_eval' => $formasiEval,
                    'kebutuhan_tujuan_eval' => $kebutuhanTujuanEval,
                    'wilayah_eval' => $wilayahEval,
                    'unit_asal_eval' => $unitAsalEval,

                    // Matriks 4 Kriteria TOPSIS Mode 1 (sesuai Excel Revisi PNS -> Unit Kerja):
                    'C1' => (float)$jarakBaru,                    // Cost (0.35): Jarak (km)
                    'C2' => (float)$formasiEval['skor'],          // Benefit (0.20): Formasi Jabatan (<=1:1, 2-3:2, >3:3)
                    'C3' => (float)$kebutuhanTujuanEval['skor'],  // Cost (0.20): Kebutuhan Pegawai Unit Tujuan (<=50%:1, <=75%:2, >75%:3)
                    'C4' => (float)$wilayahEval['skor'],          // Benefit (0.25): Wilayah (Beda Kec:1, Sama Kec:2, Sama Kec&Desa:3)
                ];

                $unitDetails[$unit->id] = $unit;
            }

            $filterSummary = [
                'total_unit_lain' => $allCandidateUnits->count(),
                'unit_dalam_radius' => count($alternatives),
                'unit_cocok_formasi' => $unitTersediaCount,
                'radius_label' => $isAllRadius ? 'Formasi Sesuai (Semua Jarak)' : "Formasi Sesuai (Radius ≤ {$activeRadiusKm} km)",
                'fallback_used' => $fallbackUsed,
                'nearest_km' => $matchingUnits->first()['jarak'] ?? null,
                'aturan_match' => $this->mutasiRule->deskripsiAturanMatch($selectedAsn),
            ];

            // Bobot kriteria dinamis dari database
            $criteriaWeights = [];
            foreach ($kriteriaModels as $k) {
                $criteriaWeights[$k->kode_kriteria] = [
                    'bobot' => $k->bobot,
                    'atribut' => $k->atribut,
                ];
            }

            if (!empty($alternatives) && !empty($criteriaWeights)) {
                $alternativesList = array_values($alternatives);
                $topsisResult = $this->topsis->calculate($alternativesList, $criteriaWeights);
                $ranked = $topsisResult['ranked'];

                foreach ($ranked as &$item) {
                    $altId = $item['alternative']['id'] ?? null;
                    $item['id'] = $altId;
                    $item['vi'] = $item['v_value'];
                    $item['unit'] = $unitDetails[$altId] ?? null;
                    $altInfo = $alternatives['unit_' . $altId] ?? null;
                    $item['jarak_baru_km'] = $altInfo['jarak_baru_km'] ?? 0;
                    $item['haversine_km'] = $altInfo['haversine_km'] ?? 0;
                    $item['durasi_menit'] = $altInfo['durasi_menit'] ?? null;
                    $item['sumber_jarak'] = $altInfo['sumber_jarak'] ?? 'osrm';
                    $item['hemat_jarak_km'] = $altInfo['hemat_jarak_km'] ?? 0;
                    $item['masa_jabatan_tahun'] = $kelayakan['masa_jabatan_tahun'];
                    $item['masa_kerja_tahun'] = $kelayakan['masa_kerja_tahun'];
                    $item['masa_kerja_keluar_ok'] = $kelayakan['masa_kerja_keluar_ok'];
                    $item['min_masa_jabatan_tahun'] = $kelayakan['min_masa_jabatan_tahun'];
                    $item['min_masa_kerja_keluar_tahun'] = $kelayakan['min_masa_kerja_keluar_tahun'];
                    $item['kebutuhan_staf'] = $altInfo['kuota_cocok'] ?? 0;
                    $item['has_formasi'] = ($altInfo['kuota_cocok'] ?? 0) > 0 ? 1 : 0;
                    $item['formasi_cocok'] = $altInfo['formasi_cocok'] ?? [];
                    $item['formasi_eval'] = $altInfo['formasi_eval'] ?? null;
                    $item['kebutuhan_tujuan_eval'] = $altInfo['kebutuhan_tujuan_eval'] ?? null;
                    $item['wilayah_eval'] = $altInfo['wilayah_eval'] ?? null;
                    $item['unit_asal_eval'] = $altInfo['unit_asal_eval'] ?? $unitAsalEval;
                }
                unset($item);
            }
        }

        return compact(
            'asnList',
            'selectedAsn',
            'kriteriaModels',
            'ranked',
            'topsisResult',
            'alternativesList',
            'kelayakan',
            'unitAsalEval',
            'filterSummary',
            'defaultRadiusKm',
            'radiusParam',
            'cutOffDate'
        );
    }

    /**
     * =========================================================================
     * BUILDER MODE 2: REKOMENDASI SPK "DINAS TO PNS" (4 KRITERIA)
     * =========================================================================
     */
    protected function buildDinasToPnsData(Request $request): array
    {
        $unitList = UnitKerja::orderBy('nama_unit')->get();
        $selectedUnitId = $request->get('unit_id');
        $cutOffDate = $this->resolveCutOffDate($request);

        $kriteriaModels = TopsisKriteria::where('kategori_mode', 'dinas_to_pns')
            ->where('is_active', true)
            ->orderBy('kode_kriteria')
            ->get();

        $selectedUnit = null;
        $topsisResult = null;
        $ranked = [];
        $unitTujuanEval = null;
        $openFormasiUnit = collect();
        $filterSummary = null;
        $alternativesList = [];
        $rules = MutasiRuleService::getRules();

        if ($selectedUnitId) {
            $selectedUnit = UnitKerja::findOrFail($selectedUnitId);
            $unitStats = $this->mutasiRule->getAllUnitStats();
            $unitTujuanEval = $this->mutasiRule->evaluasiUnitAsal($selectedUnit, $unitStats);

            $openFormasiUnit = FormasiJabatan::with('masterJabatan')
                ->where('id_unit_kerja', $selectedUnit->id)
                ->where('kuota_lowong', '>', 0)
                ->get();

            // Ambil PNS yang saat ini bertugas di Dinas terpilih (Dinas A -> PNS A)
            $candidateAsns = AsnMaster::with(['unitSaatIni', 'masterJabatan'])
                ->where('id_unit_saat_ini', $selectedUnit->id)
                ->whereNotNull('domisili_lat')
                ->whereNotNull('domisili_lng')
                ->orderBy('nama')
                ->get();

            $alternatives = [];
            $asnDetails = [];
            $skippedMasaJabatan = 0;

            // Hitung jarak rute jalan raya riil via OSRM secara paralel untuk seluruh PNS unit terpilih
            $osrmPairsMode2 = [];
            if ($selectedUnit->kantor_lat && $selectedUnit->kantor_lng) {
                foreach ($candidateAsns as $asn) {
                    $osrmPairsMode2[$asn->id] = [
                        'lat1' => (float)$asn->domisili_lat,
                        'lng1' => (float)$asn->domisili_lng,
                        'lat2' => (float)$selectedUnit->kantor_lat,
                        'lng2' => (float)$selectedUnit->kantor_lng,
                    ];
                }
            }
            $osrmRoutesMode2 = !empty($osrmPairsMode2)
                ? $this->osrm->calculateBatchRoutes($osrmPairsMode2)
                : [];

            foreach ($candidateAsns as $asn) {
                $kelayakan = $this->mutasiRule->cekKelayakanAsn($asn, $cutOffDate);
                // Seluruh PNS di unit terpilih masuk matriks TOPSIS Mode 2 (sesuai Excel acuan BKPSDM);
                // status syarat masa jabatan tetap dicatat sebagai informasi kelayakan.
                if (!$kelayakan['masa_jabatan_ok']) {
                    $skippedMasaJabatan++;
                }

                $routeM2 = $osrmRoutesMode2[$asn->id] ?? null;
                $jarakKeDinas = $routeM2 !== null
                    ? (float)$routeM2['jarak_km']
                    : (float)($asn->jarak_ke_kantor_km ?: 0.0);
                $haversineM2 = $routeM2 !== null
                    ? (float)($routeM2['haversine_km'] ?? 0.0)
                    : (float)($asn->jarak_ke_kantor_km ?: 0.0);
                $durasiM2 = $routeM2['durasi_menit'] ?? null;
                $sumberM2 = $routeM2['sumber'] ?? 'osrm';

                $wilayahEval = $this->mutasiRule->evaluasiWilayahMode2($asn, $selectedUnit);

                $asnKey = 'asn_' . $asn->id;
                $alternatives[$asnKey] = [
                    'id' => $asn->id,
                    'label_alt' => $asn->nama,
                    'nama' => $asn->nama,
                    'nip' => $asn->nip,
                    'jabatan' => $asn->jabatan,
                    'jarak_ke_dinas_km' => $jarakKeDinas,
                    'haversine_km' => $haversineM2,
                    'durasi_menit' => $durasiM2,
                    'sumber_jarak' => $sumberM2,
                    'hemat_jarak_km' => 0.0,
                    'masa_jabatan_tahun' => $kelayakan['masa_jabatan_tahun'],
                    'masa_kerja_tahun' => $kelayakan['masa_kerja_tahun'],
                    'masa_kerja_keluar_ok' => $kelayakan['masa_kerja_keluar_ok'],
                    'min_masa_jabatan_tahun' => $kelayakan['min_masa_jabatan_tahun'],
                    'min_masa_kerja_keluar_tahun' => $kelayakan['min_masa_kerja_keluar_tahun'],
                    'unit_asal_eval' => $unitTujuanEval,
                    'wilayah_eval' => $wilayahEval,
                    'kondisi_unit_asal_skor' => $unitTujuanEval['skor'],

                    // Matriks 4 Kriteria TOPSIS Mode 2 (sesuai Excel Revisi Dinas -> PNS):
                    'C1' => (float)$jarakKeDinas,                   // Benefit (0.35): Jarak (makin jauh makin prioritas)
                    'C2' => (float)$kelayakan['masa_jabatan_tahun'], // Benefit (0.20): Masa Jabatan (YEARFRAC)
                    'C3' => (float)$kelayakan['masa_kerja_tahun'],   // Benefit (0.20): Masa Kerja (YEARFRAC)
                    'C4' => (float)$wilayahEval['skor'],             // Cost (0.25): Wilayah (Luar Kab:1, Beda Kec:2, Satu Kec:3)
                ];

                $asnDetails[$asn->id] = $asn;
            }

            $filterSummary = [
                'total_pns_unit' => $candidateAsns->count(),
                'lolos_syarat_mutlak' => count($alternatives),
                'gugur_masa_jabatan' => $skippedMasaJabatan,
                'min_masa_jabatan_tahun' => $rules['min_masa_jabatan_tahun'],
            ];

            $criteriaWeights = [];
            foreach ($kriteriaModels as $k) {
                $criteriaWeights[$k->kode_kriteria] = [
                    'bobot' => $k->bobot,
                    'atribut' => $k->atribut,
                ];
            }

            if (!empty($alternatives) && !empty($criteriaWeights)) {
                $alternativesList = array_values($alternatives);
                $topsisResult = $this->topsis->calculate($alternativesList, $criteriaWeights);
                $ranked = $topsisResult['ranked'];

                foreach ($ranked as &$item) {
                    $altId = $item['alternative']['id'] ?? null;
                    $item['id'] = $altId;
                    $item['vi'] = $item['v_value'];
                    $item['asn'] = $asnDetails[$altId] ?? null;
                    $altInfo = $alternatives['asn_' . $altId] ?? null;
                    $item['jarak_ke_dinas_km'] = $altInfo['jarak_ke_dinas_km'] ?? 0;
                    $item['haversine_km'] = $altInfo['haversine_km'] ?? 0;
                    $item['durasi_menit'] = $altInfo['durasi_menit'] ?? null;
                    $item['sumber_jarak'] = $altInfo['sumber_jarak'] ?? 'osrm';
                    $item['hemat_jarak_km'] = $altInfo['hemat_jarak_km'] ?? 0;
                    $item['masa_jabatan_tahun'] = $altInfo['masa_jabatan_tahun'] ?? 0;
                    $item['masa_kerja_tahun'] = $altInfo['masa_kerja_tahun'] ?? 0;
                    $item['masa_kerja_keluar_ok'] = $altInfo['masa_kerja_keluar_ok'] ?? false;
                    $item['min_masa_jabatan_tahun'] = $altInfo['min_masa_jabatan_tahun'] ?? 2;
                    $item['min_masa_kerja_keluar_tahun'] = $altInfo['min_masa_kerja_keluar_tahun'] ?? 5;
                    $item['unit_asal_eval'] = $altInfo['unit_asal_eval'] ?? $unitTujuanEval;
                    $item['wilayah_eval'] = $altInfo['wilayah_eval'] ?? null;
                    $item['kondisi_unit_asal_skor'] = $altInfo['kondisi_unit_asal_skor'] ?? 2;
                }
                unset($item);
            }
        }

        return compact(
            'unitList',
            'selectedUnit',
            'kriteriaModels',
            'ranked',
            'topsisResult',
            'alternativesList',
            'unitTujuanEval',
            'openFormasiUnit',
            'filterSummary',
            'cutOffDate'
        );
    }

    /**
     * Menyimpan hasil kalkulasi rekomendasi ke Database Baperjakat.
     */
    public function simpanRekomendasi(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'id_asn' => 'required|exists:asn_master,id',
            'id_unit_tujuan' => 'required|exists:unit_kerja,id',
            'jarak_baru_km' => 'required|numeric',
            'selisih_hemat_jarak_km' => 'required|numeric',
            'nilai_preferensi_v' => 'required|numeric',
            'ranking' => 'required|integer',
            'catatan' => 'nullable|string',
        ]);

        $asn = AsnMaster::findOrFail($validated['id_asn']);

        RekomendasiMutasi::updateOrCreate(
            [
                'id_asn' => $asn->id,
                'id_unit_tujuan' => $validated['id_unit_tujuan'],
            ],
            [
                'id_unit_asal' => $asn->id_unit_saat_ini,
                'jarak_asal_km' => $asn->jarak_ke_kantor_km ?: 15.0,
                'jarak_baru_km' => $validated['jarak_baru_km'],
                'selisih_hemat_jarak_km' => $validated['selisih_hemat_jarak_km'],
                'nilai_preferensi_v' => $validated['nilai_preferensi_v'],
                'ranking' => $validated['ranking'],
                'status_usulan' => 'diajukan_baperjakat',
                'catatan_baperjakat' => $validated['catatan'] ?? 'Diajukan melalui SPK TOPSIS multi-kriteria.',
                'tanggal_kalkulasi' => now(),
            ]
        );

        return back()->with('success', "Rekomendasi mutasi untuk {$asn->nama} berhasil diajukan ke Sidang Baperjakat BKPSDM!");
    }

    /**
     * Menampilkan riwayat rekomendasi mutasi & sidang Baperjakat.
     */
    public function riwayat(): View
    {
        $riwayat = RekomendasiMutasi::with(['asn', 'unitAsal', 'unitTujuan'])
            ->orderByDesc('tanggal_kalkulasi')
            ->get();

        return view('topsis.riwayat', compact('riwayat'));
    }

    /**
     * Menyetujui usulan rekomendasi mutasi dan menerbitkan SK Mutasi.
     */
    public function approveUsulan(Request $request, int $id): RedirectResponse
    {
        $usulan = RekomendasiMutasi::with(['asn', 'unitAsal', 'unitTujuan'])->findOrFail($id);

        if ($usulan->status_usulan === 'disetujui') {
            return back()->with('error', 'Usulan mutasi ini sudah berstatus disetujui sebelumnya.');
        }

        $asn = $usulan->asn;
        $unitAsal = $usulan->unitAsal;
        $unitTujuan = $usulan->unitTujuan;

        // 1. Update status usulan Baperjakat
        $catatan = $request->input('catatan', 'Disetujui melalui Sidang Penilai Kinerja / Baperjakat BKPSDM.');
        $usulan->update([
            'status_usulan' => 'disetujui',
            'catatan_baperjakat' => $catatan,
        ]);

        // 2. Eksekusi perpindahan unit kerja pada data master ASN
        $asn->update([
            'id_unit_saat_ini' => $unitTujuan->id,
            'jarak_ke_kantor_km' => $usulan->jarak_baru_km,
            'status_permohonan_mutasi' => false,
            'alasan_mutasi' => null,
        ]);

        // 3. Update kapasitas bezetting & kuota makro unit kerja jika berbeda
        if ($unitAsal && $unitAsal->id !== $unitTujuan->id) {
            $unitAsal->decrement('bezetting_saat_ini');
            $unitAsal->increment('kuota_formasi_kosong');

            $unitTujuan->increment('bezetting_saat_ini');
            if ($unitTujuan->kuota_formasi_kosong > 0) {
                $unitTujuan->decrement('kuota_formasi_kosong');
            }
        }

        return redirect()->route('topsis.riwayat')
            ->with('success', "SK Mutasi Diterbitkan! ASN {$asn->nama} resmi dipindahkan dari {$unitAsal->nama_unit} ke {$unitTujuan->nama_unit}.");
    }

    /**
     * Menolak usulan rekomendasi mutasi dengan catatan sidang.
     */
    public function rejectUsulan(Request $request, int $id): RedirectResponse
    {
        $usulan = RekomendasiMutasi::with('asn')->findOrFail($id);
        $alasan = $request->input('catatan_penolakan', 'Ditolak berdasarkan pertimbangan sidang Baperjakat.');

        $usulan->update([
            'status_usulan' => 'ditolak',
            'catatan_baperjakat' => $alasan,
        ]);

        if ($usulan->asn) {
            $usulan->asn->update([
                'status_permohonan_mutasi' => false,
            ]);
        }

        return redirect()->route('topsis.riwayat')
            ->with('success', "Usulan mutasi untuk ASN {$usulan->asn->nama} telah ditolak.");
    }

    /**
     * Menyimpan snapshot hasil perhitungan TOPSIS (Mode 1 / Mode 2) ke database
     * untuk arsip riwayat & export laporan PDF/Excel.
     */
    public function simpanRiwayatTopsis(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mode' => 'required|in:pns_to_dinas,dinas_to_pns',
            'asn_id' => 'nullable|integer|exists:asn_master,id',
            'unit_id' => 'nullable|integer|exists:unit_kerja,id',
            'radius' => 'nullable|string|max:20',
            'tanggal_cutoff' => 'nullable|date_format:Y-m-d',
            'catatan' => 'nullable|string|max:500',
        ]);

        $mode = $validated['mode'];
        $cutOffDate = $this->resolveCutOffDate($request);
        $cutOffFormatted = \Carbon\Carbon::createFromFormat('Y-m-d', $cutOffDate)->format('d/m/Y');

        if ($mode === 'pns_to_dinas') {
            if (empty($validated['asn_id'])) {
                return back()->with('error', 'Pilih Pegawai PNS terlebih dahulu sebelum menyimpan hasil TOPSIS.');
            }
            $data = $this->buildPnsToDinasData($request);
            $ranked = $data['ranked'] ?? [];
            if (empty($ranked)) {
                return back()->with('error', 'Tidak ada hasil ranking TOPSIS yang dapat disimpan.');
            }

            $asn = $data['selectedAsn'];
            $rows = [];
            foreach ($ranked as $item) {
                $fe = $item['formasi_eval'] ?? [];
                $ke = $item['kebutuhan_tujuan_eval'] ?? [];
                $we = $item['wilayah_eval'] ?? [];
                $rows[] = [
                    'rank' => $item['rank'],
                    'alternatif' => $item['unit']->nama_unit ?? '-',
                    'sub_info' => $item['unit']->kategori ?? '-',
                    'c1_jarak' => $item['jarak_baru_km'] ?? 0,
                    'hemat_jarak' => $item['hemat_jarak_km'] ?? 0,
                    'c2_formasi' => ($fe['kuota_cocok'] ?? 0) . ' lowong (Skor ' . (int)($fe['skor'] ?? 0) . ')' . (!empty($fe['labels']) ? ' — ' . implode('; ', $fe['labels']) : ''),
                    'c3_kebutuhan_unit' => isset($ke['persentase']) ? "{$ke['persentase']}% — {$ke['status']} (Skor " . (int)($ke['skor'] ?? 0) . ", Bez {$ke['bezetting']}/ABK {$ke['abk']})" : '-',
                    'c4_wilayah' => isset($we['label']) ? "{$we['unit_desa']} / {$we['unit_kec']} ({$we['label']}, Skor " . (int)($we['skor'] ?? 0) . ')' : '-',
                    'd_positive' => $item['d_positive'] ?? 0,
                    'd_negative' => $item['d_negative'] ?? 0,
                    'vi' => $item['vi'] ?? 0,
                ];
            }

            $top1 = $rows[0] ?? null;
            RiwayatTopsis::create([
                'user_id' => auth()->id(),
                'mode' => 'pns_to_dinas',
                'target_id' => $asn->id,
                'target_label' => $asn->nama . ' (NIP. ' . $asn->nip . ')',
                'target_sublabel' => ($asn->jabatan ?? '-') . ' — ' . ($asn->unitSaatIni->nama_unit ?? '-'),
                'radius_label' => ($data['filterSummary']['radius_label'] ?? 'Formasi Sesuai') . " • Cut-Off: {$cutOffFormatted}",
                'total_alternatif' => count($rows),
                'top1_label' => $top1['alternatif'] ?? null,
                'top1_vi' => $top1['vi'] ?? null,
                'kriteria_snapshot' => $data['kriteriaModels']->map(fn($k) => [
                    'kode' => $k->kode_kriteria,
                    'nama' => $k->nama_kriteria,
                    'atribut' => $k->atribut,
                    'bobot' => (float)$k->bobot,
                ])->values()->toArray(),
                'hasil_ranking' => $rows,
                'catatan' => $validated['catatan'] ?? null,
            ]);
        } else {
            if (empty($validated['unit_id'])) {
                return back()->with('error', 'Pilih Dinas / Unit Kerja terlebih dahulu sebelum menyimpan hasil TOPSIS.');
            }
            $data = $this->buildDinasToPnsData($request);
            $ranked = $data['ranked'] ?? [];
            if (empty($ranked)) {
                return back()->with('error', 'Tidak ada hasil ranking TOPSIS yang dapat disimpan.');
            }

            $unit = $data['selectedUnit'];
            $rows = [];
            foreach ($ranked as $item) {
                $we = $item['wilayah_eval'] ?? [];
                $rows[] = [
                    'rank' => $item['rank'],
                    'alternatif' => ($item['asn']->nama ?? '-') . ' (NIP. ' . ($item['asn']->nip ?? '-') . ')',
                    'sub_info' => $item['asn']->jabatan ?? '-',
                    'c1_jarak' => $item['jarak_ke_dinas_km'] ?? 0,
                    'c2_masa_jabatan' => $item['masa_jabatan_tahun'] ?? 0,
                    'c3_masa_kerja' => $item['masa_kerja_tahun'] ?? 0,
                    'c4_wilayah' => isset($we['label']) ? "{$we['label']} (Skor " . (int)($we['skor'] ?? 0) . " — {$we['asn_kec']}, {$we['asn_kab']})" : '-',
                    'd_positive' => $item['d_positive'] ?? 0,
                    'd_negative' => $item['d_negative'] ?? 0,
                    'vi' => $item['vi'] ?? 0,
                ];
            }

            $top1 = $rows[0] ?? null;
            RiwayatTopsis::create([
                'user_id' => auth()->id(),
                'mode' => 'dinas_to_pns',
                'target_id' => $unit->id,
                'target_label' => $unit->nama_unit,
                'target_sublabel' => $unit->kategori ?? 'OPD',
                'radius_label' => "PNS Unit Terpilih (4 Kriteria) • Cut-Off: {$cutOffFormatted}",
                'total_alternatif' => count($rows),
                'top1_label' => $top1['alternatif'] ?? null,
                'top1_vi' => $top1['vi'] ?? null,
                'kriteria_snapshot' => $data['kriteriaModels']->map(fn($k) => [
                    'kode' => $k->kode_kriteria,
                    'nama' => $k->nama_kriteria,
                    'atribut' => $k->atribut,
                    'bobot' => (float)$k->bobot,
                ])->values()->toArray(),
                'hasil_ranking' => $rows,
                'catatan' => $validated['catatan'] ?? null,
            ]);
        }

        return redirect()->route('topsis.index', ['mode' => 'riwayat'])
            ->with('success', 'Hasil perhitungan TOPSIS berhasil disimpan ke arsip Riwayat & Laporan! Siap di-export ke PDF maupun Excel.');
    }

    /**
     * Menampilkan tampilan cetak laporan resmi BKPSDM siap Save as PDF.
     */
    public function exportLaporanPdf(int $id): View
    {
        $record = RiwayatTopsis::with('user')->findOrFail($id);
        return view('topsis.laporan-pdf', compact('record'));
    }

    /**
     * Mengunduh laporan hasil TOPSIS dalam format Excel (.xls) rapi.
     */
    public function exportLaporanExcel(int $id): Response
    {
        $record = RiwayatTopsis::with('user')->findOrFail($id);
        $isMode1 = ($record->mode === 'pns_to_dinas');
        $slugMode = $isMode1 ? 'PNS_ke_Dinas' : 'Dinas_ke_PNS';
        $filename = 'Laporan_TOPSIS_' . $slugMode . '_' . $record->created_at->format('Ymd_His') . '.xls';

        $html = view('topsis.laporan-excel', compact('record', 'isMode1'))->render();

        return response($html, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    /**
     * Menghapus record riwayat laporan TOPSIS.
     */
    public function destroyRiwayatTopsis(int $id): RedirectResponse
    {
        $record = RiwayatTopsis::findOrFail($id);
        $record->delete();

        return redirect()->route('topsis.index', ['mode' => 'riwayat'])
            ->with('success', 'Arsip riwayat perhitungan TOPSIS berhasil dihapus.');
    }
}
