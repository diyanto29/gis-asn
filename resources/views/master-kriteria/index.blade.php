@extends('layouts.app')

@section('title', 'Master Kriteria & Pembobotan TOPSIS')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Master Kriteria & Pembobotan TOPSIS</h1>
            <p class="text-sm text-slate-500 mt-1">
                Pengelolaan komponen kriteria keputusan, atribut (Cost/Benefit), dan rasio pembobotan dinamis (Dynamic Weighting).
            </p>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="openAddCriteriaModal()" class="inline-flex items-center gap-2 px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-sm font-semibold shadow-sm transition">
                <i data-lucide="plus-circle" class="w-4 h-4 text-emerald-400"></i> Tambah Kriteria Baru
            </button>
        </div>
    </div>

    <!-- Mode Switcher Tabs -->
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 pb-3">
        <a href="{{ route('master-kriteria.index', ['mode' => 'pns_to_dinas']) }}" class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition {{ $currentMode === 'pns_to_dinas' ? 'bg-blue-700 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-50 border border-slate-200' }}">
            <i data-lucide="user-check" class="w-4 h-4"></i>
            <span>Mode 1: PNS to Dinas (Pegawai Cari Kantor)</span>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono {{ $currentMode === 'pns_to_dinas' ? 'bg-blue-800 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $countPnsToDinas }} Kriteria</span>
        </a>
        <a href="{{ route('master-kriteria.index', ['mode' => 'dinas_to_pns']) }}" class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition {{ $currentMode === 'dinas_to_pns' ? 'bg-blue-700 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-50 border border-slate-200' }}">
            <i data-lucide="building-2" class="w-4 h-4"></i>
            <span>Mode 2: Dinas to PNS (Dinas Cari Pegawai)</span>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono {{ $currentMode === 'dinas_to_pns' ? 'bg-blue-800 text-white' : 'bg-slate-100 text-slate-700' }}">{{ $countDinasToPns }} Kriteria</span>
        </a>
    </div>

    {{-- HIDE SEMENTARA CARD PRESET SESUAI PERMINTAAN --}}
    <!-- Info & Presets Banner -->
    <div class="hidden bg-white rounded-xl border border-slate-200 p-5 shadow-sm space-y-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                    <i data-lucide="sliders" class="w-4 h-4 text-blue-600"></i> Preset Skenario Kebijakan Kepegawaian
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pilih skenario siap pakai atau atur bobot manual. Sesuai kaidah ilmiah MCDM TOPSIS, total bobot kriteria aktif <strong>wajib tepat 100% (1.00)</strong>.
                </p>
            </div>
            <!-- Preset Buttons -->
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="applyPreset('three')" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold rounded-lg transition border border-slate-200">
                    3 Kriteria (Jarak, Hemat, Masa)
                </button>
                <button type="button" onclick="applyPreset('four')" class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-800 text-xs font-bold rounded-lg transition border border-blue-200">
                    4 Kriteria (Standar BKPSDM)
                </button>
                <button type="button" onclick="applyPreset('five')" class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs font-bold rounded-lg transition border border-emerald-200">
                    5 Kriteria (+ SKP Kinerja)
                </button>
            </div>
        </div>
    </div>

    <!-- Main Weight Form -->
    <form id="weightForm" method="POST" action="{{ route('master-kriteria.update-bobot') }}" class="space-y-6">
        @csrf
        <input type="hidden" name="kategori_mode" value="{{ $currentMode }}">

        {{-- HIDE SEMENTARA CARD TOTAL AKUMULASI BOBOT SESUAI PERMINTAAN --}}
        <!-- Total Meter Bar -->
        <div class="hidden bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex-1 space-y-2">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-bold text-slate-700">Total Akumulasi Bobot Kriteria Aktif:</span>
                    <span id="totalBadge" class="font-extrabold text-sm font-mono {{ abs($totalBobot - 1.00) <= 0.01 ? 'text-emerald-600' : 'text-rose-600 animate-pulse' }}">
                        {{ round($totalBobot * 100) }}% ({{ number_format($totalBobot, 2) }})
                    </span>
                </div>
                <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
                    <div id="totalBar" class="h-full {{ abs($totalBobot - 1.00) <= 0.01 ? 'bg-emerald-500' : 'bg-rose-500' }} transition-all duration-300 rounded-full" style="width: {{ min(100, max(0, round($totalBobot * 100))) }}%;"></div>
                </div>
                <div id="statusMsg" class="text-[11px] flex items-center gap-1.5">
                    @if (abs($totalBobot - 1.00) <= 0.01)
                        <i data-lucide="check-circle" class="w-3.5 h-3.5 text-emerald-600"></i>
                        <span class="text-emerald-700 font-semibold">Total bobot kriteria aktif tepat 100%. Sesuai kaidah ilmiah TOPSIS.</span>
                    @else
                        <i data-lucide="alert-circle" class="w-3.5 h-3.5 text-rose-600"></i>
                        <span class="text-rose-700 font-semibold">Total bobot wajib tepat 100% (1.00). Gunakan tombol Auto-Normalize.</span>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" onclick="autoNormalize()" class="px-3.5 py-2 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 rounded-lg text-xs font-bold transition flex items-center gap-1.5 shadow-xs" title="Normalisasi matematis otomatis agar total tepat 100%">
                    <i data-lucide="wand-2" class="w-3.5 h-3.5 text-amber-600"></i> Auto-Normalize 100%
                </button>
                <button type="submit" id="submitWeightsBtn" {{ abs($totalBobot - 1.00) > 0.01 ? 'disabled' : '' }} class="px-5 py-2 bg-blue-700 hover:bg-blue-800 disabled:opacity-50 disabled:cursor-not-allowed text-white rounded-lg text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                    <i data-lucide="save" class="w-3.5 h-3.5"></i> Simpan Pembobotan
                </button>
            </div>
        </div>

        <!-- Kriteria List Table -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="bg-slate-50 text-slate-700 text-xs uppercase font-semibold border-b border-slate-200">
                        <tr>
                            <th class="px-5 py-3.5 w-16">Kode</th>
                            <th class="px-5 py-3.5">Nama Parameter Kriteria</th>
                            <th class="px-5 py-3.5 text-center">Atribut</th>
                            <th class="px-5 py-3.5 text-center">Status</th>
                            <th class="px-5 py-3.5 w-64 text-center">Bobot Kepentingan</th>
                            <th class="px-5 py-3.5 text-center w-28">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($kriteria as $k)
                            <tr class="table-row-standard group {{ $k->is_active ? '' : 'bg-slate-50/50 opacity-60' }}">
                                <td class="px-5 py-3.5 font-bold font-mono text-slate-900 text-xs">
                                    <span class="px-2 py-1 bg-slate-100 rounded text-slate-700 border border-slate-200">{{ $k->kode_kriteria }}</span>
                                </td>
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-slate-900">{{ $k->nama_kriteria }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">Parameter Key: <code>{{ $k->parameter_key ?? '-' }}</code></div>
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $k->keterangan ?? '-' }}</div>
                                    @if (str_contains((string)$k->parameter_key, 'jarak'))
                                        <div class="mt-2 p-2 rounded-lg bg-emerald-50/60 border border-emerald-200 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <i data-lucide="git-branch" class="w-3.5 h-3.5 text-emerald-700 shrink-0"></i>
                                                <span class="font-bold text-emerald-900">Subkriteria Jarak:</span>
                                                <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 border border-blue-300 font-bold text-[10px]">Radius Cari &le; {{ $mutasiRules['radius_terdekat_km'] ?? 10 }} km</span>
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-300 font-semibold text-[10px]">Dekat (&lt; {{ $mutasiRules['jarak_dekat_max_km'] ?? 5 }} km)</span>
                                                <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200 font-semibold text-[10px]">Sedang ({{ $mutasiRules['jarak_dekat_max_km'] ?? 5 }}–{{ $mutasiRules['jarak_jauh_min_km'] ?? 20 }} km)</span>
                                                <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-800 border border-rose-200 font-semibold text-[10px]">Terjauh (&gt; {{ $mutasiRules['jarak_jauh_min_km'] ?? 20 }} km)</span>
                                            </div>
                                            <button type="button" onclick='openEditCriteriaModal(@json($k))' class="px-2 py-0.5 rounded bg-white hover:bg-emerald-100 text-emerald-800 border border-emerald-300 text-[10px] font-bold transition inline-flex items-center gap-1">
                                                <i data-lucide="edit-2" class="w-3 h-3"></i> Edit Subkriteria
                                            </button>
                                        </div>
                                    @elseif (str_contains((string)$k->parameter_key, 'masa_jabatan'))
                                        <div class="mt-2 p-2 rounded-lg bg-blue-50/70 border border-blue-200 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                            <div class="flex items-center gap-1.5 text-blue-900">
                                                <i data-lucide="git-branch" class="w-3.5 h-3.5 text-blue-700 shrink-0"></i>
                                                <span><strong>Subkriteria:</strong> Batas Minimal Masa Jabatan (TMT Jabatan) &ge; <span class="px-1.5 py-0.5 rounded bg-blue-700 text-white font-mono font-bold">{{ $mutasiRules['min_masa_jabatan_tahun'] ?? 2 }} Tahun</span> (Mutlak)</span>
                                            </div>
                                            <button type="button" onclick='openEditCriteriaModal(@json($k))' class="px-2 py-0.5 rounded bg-white hover:bg-blue-100 text-blue-700 border border-blue-300 text-[10px] font-bold transition inline-flex items-center gap-1">
                                                <i data-lucide="edit-2" class="w-3 h-3"></i> Edit Subkriteria
                                            </button>
                                        </div>
                                    @elseif (str_contains((string)$k->parameter_key, 'masa_kerja'))
                                        <div class="mt-2 p-2 rounded-lg bg-indigo-50/70 border border-indigo-200 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                            <div class="flex items-center gap-1.5 text-indigo-900">
                                                <i data-lucide="git-branch" class="w-3.5 h-3.5 text-indigo-700 shrink-0"></i>
                                                <span><strong>Subkriteria:</strong> Batas Minimal Masa Kerja Keluar Kab. XYZ (TMT CPNS) &gt; <span class="px-1.5 py-0.5 rounded bg-indigo-700 text-white font-mono font-bold">{{ $mutasiRules['min_masa_kerja_keluar_tahun'] ?? 5 }} Tahun</span></span>
                                            </div>
                                            <button type="button" onclick='openEditCriteriaModal(@json($k))' class="px-2 py-0.5 rounded bg-white hover:bg-indigo-100 text-indigo-700 border border-indigo-300 text-[10px] font-bold transition inline-flex items-center gap-1">
                                                <i data-lucide="edit-2" class="w-3 h-3"></i> Edit Subkriteria
                                            </button>
                                        </div>
                                    @elseif (str_contains((string)$k->parameter_key, 'formasi_jabatan'))
                                        @php
                                            $fPasMax = (int)($mutasiRules['formasi_pas_max_kuota'] ?? 1);
                                            $fCukupMax = (int)($mutasiRules['formasi_cukup_max_kuota'] ?? 3);
                                            $fPasSkor = rtrim(rtrim(number_format((float)($mutasiRules['formasi_pas_skor'] ?? 1), 2, '.', ''), '0'), '.');
                                            $fCukupSkor = rtrim(rtrim(number_format((float)($mutasiRules['formasi_cukup_skor'] ?? 2), 2, '.', ''), '0'), '.');
                                            $fBanyakSkor = rtrim(rtrim(number_format((float)($mutasiRules['formasi_banyak_skor'] ?? 3), 2, '.', ''), '0'), '.');
                                        @endphp
                                        <div class="mt-2 p-2 rounded-lg bg-emerald-50/60 border border-emerald-200 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                            <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-semibold">
                                                <i data-lucide="git-branch" class="w-3.5 h-3.5 text-emerald-700 shrink-0"></i>
                                                <span class="font-bold text-emerald-900">Subkriteria Formasi:</span>
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200">Lowong &le; {{ $fPasMax }} (Pas): Skor {{ $fPasSkor }}</span>
                                                <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 border border-blue-200">Lowong {{ $fPasMax + 1 }}–{{ $fCukupMax }} (Cukup): Skor {{ $fCukupSkor }}</span>
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-300">Lowong &gt; {{ $fCukupMax }} (Banyak): Skor {{ $fBanyakSkor }}</span>
                                            </div>
                                            <button type="button" onclick='openEditCriteriaModal(@json($k))' class="px-2 py-0.5 rounded bg-white hover:bg-emerald-100 text-emerald-800 border border-emerald-300 text-[10px] font-bold transition inline-flex items-center gap-1">
                                                <i data-lucide="edit-2" class="w-3 h-3"></i> Edit Subkriteria
                                            </button>
                                        </div>
                                    @elseif (str_contains((string)$k->parameter_key, 'kebutuhan_unit_tujuan'))
                                        @php
                                            $utSkPct = rtrim(rtrim(number_format((float)($mutasiRules['unit_tujuan_sangat_kurang_max_pct'] ?? 50), 1, '.', ''), '0'), '.');
                                            $utKPct = rtrim(rtrim(number_format((float)($mutasiRules['unit_tujuan_kurang_max_pct'] ?? 75), 1, '.', ''), '0'), '.');
                                            $utSkSkor = rtrim(rtrim(number_format((float)($mutasiRules['unit_tujuan_sangat_kurang_skor'] ?? 1), 2, '.', ''), '0'), '.');
                                            $utKSkor = rtrim(rtrim(number_format((float)($mutasiRules['unit_tujuan_kurang_skor'] ?? 2), 2, '.', ''), '0'), '.');
                                            $utCSkor = rtrim(rtrim(number_format((float)($mutasiRules['unit_tujuan_cukup_skor'] ?? 3), 2, '.', ''), '0'), '.');
                                        @endphp
                                        <div class="mt-2 p-2 rounded-lg bg-amber-50/60 border border-amber-200 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                            <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-semibold">
                                                <i data-lucide="git-branch" class="w-3.5 h-3.5 text-amber-700 shrink-0"></i>
                                                <span class="font-bold text-amber-900">Subkriteria Kebutuhan Unit:</span>
                                                <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200">&le;{{ $utSkPct }}% (Sangat Kurang): Skor {{ $utSkSkor }}</span>
                                                <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-300">&gt;{{ $utSkPct }}%–{{ $utKPct }}% (Kurang): Skor {{ $utKSkor }}</span>
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">&gt;{{ $utKPct }}% (Cukup): Skor {{ $utCSkor }}</span>
                                            </div>
                                            <button type="button" onclick='openEditCriteriaModal(@json($k))' class="px-2 py-0.5 rounded bg-white hover:bg-amber-100 text-amber-800 border border-amber-300 text-[10px] font-bold transition inline-flex items-center gap-1">
                                                <i data-lucide="edit-2" class="w-3 h-3"></i> Edit Subkriteria
                                            </button>
                                        </div>
                                    @elseif (str_contains((string)$k->parameter_key, 'kesesuaian_wilayah'))
                                        @php
                                            $wm1Beda = rtrim(rtrim(number_format((float)($mutasiRules['wilayah_m1_beda_kec_skor'] ?? 1), 2, '.', ''), '0'), '.');
                                            $wm1Kec = rtrim(rtrim(number_format((float)($mutasiRules['wilayah_m1_sama_kec_beda_desa_skor'] ?? 2), 2, '.', ''), '0'), '.');
                                            $wm1Desa = rtrim(rtrim(number_format((float)($mutasiRules['wilayah_m1_sama_kec_desa_skor'] ?? 3), 2, '.', ''), '0'), '.');
                                        @endphp
                                        <div class="mt-2 p-2 rounded-lg bg-blue-50/60 border border-blue-200 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                            <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-semibold">
                                                <i data-lucide="git-branch" class="w-3.5 h-3.5 text-blue-700 shrink-0"></i>
                                                <span class="font-bold text-blue-900">Subkriteria Wilayah:</span>
                                                <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 border border-slate-200">Beda Kecamatan: Skor {{ $wm1Beda }}</span>
                                                <span class="px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 border border-blue-300">Kecamatan Sama, Desa Beda: Skor {{ $wm1Kec }}</span>
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-300">Kecamatan &amp; Desa Sama: Skor {{ $wm1Desa }}</span>
                                            </div>
                                            <button type="button" onclick='openEditCriteriaModal(@json($k))' class="px-2 py-0.5 rounded bg-white hover:bg-blue-100 text-blue-700 border border-blue-300 text-[10px] font-bold transition inline-flex items-center gap-1">
                                                <i data-lucide="edit-2" class="w-3 h-3"></i> Edit Subkriteria
                                            </button>
                                        </div>
                                    @elseif (str_contains((string)$k->parameter_key, 'wilayah_pns'))
                                        @php
                                            $wm2Luar = rtrim(rtrim(number_format((float)($mutasiRules['wilayah_m2_luar_kab_skor'] ?? 1), 2, '.', ''), '0'), '.');
                                            $wm2Beda = rtrim(rtrim(number_format((float)($mutasiRules['wilayah_m2_beda_kec_skor'] ?? 2), 2, '.', ''), '0'), '.');
                                            $wm2Satu = rtrim(rtrim(number_format((float)($mutasiRules['wilayah_m2_satu_kec_skor'] ?? 3), 2, '.', ''), '0'), '.');
                                        @endphp
                                        <div class="mt-2 p-2 rounded-lg bg-rose-50/50 border border-rose-200 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                            <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-semibold">
                                                <i data-lucide="git-branch" class="w-3.5 h-3.5 text-rose-700 shrink-0"></i>
                                                <span class="font-bold text-rose-900">Subkriteria Wilayah:</span>
                                                <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 border border-rose-300">Di luar Kabupaten: Skor {{ $wm2Luar }} (Prioritas)</span>
                                                <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 border border-amber-200">Beda Kecamatan: Skor {{ $wm2Beda }}</span>
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Satu Kecamatan: Skor {{ $wm2Satu }}</span>
                                            </div>
                                            <button type="button" onclick='openEditCriteriaModal(@json($k))' class="px-2 py-0.5 rounded bg-white hover:bg-rose-100 text-rose-700 border border-rose-300 text-[10px] font-bold transition inline-flex items-center gap-1">
                                                <i data-lucide="edit-2" class="w-3 h-3"></i> Edit Subkriteria
                                            </button>
                                        </div>
                                    @elseif (str_contains((string)$k->parameter_key, 'kebutuhan_unit_asal'))
                                        <div class="mt-2 p-2 rounded-lg bg-slate-50 border border-slate-200 flex flex-wrap items-center justify-between gap-2 text-[11px]">
                                            <div class="flex flex-wrap items-center gap-1.5 text-[10px] font-semibold">
                                                <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-800 border border-blue-200 font-bold">Cost: Selisih = max(0, ABK &minus; Bezetting)</span>
                                                <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 border border-emerald-200">Selisih 0 (Prioritas Tertinggi)</span>
                                                <span class="px-1.5 py-0.5 rounded bg-rose-50 text-rose-700 border border-rose-200">Selisih Besar (Prioritas Rendah)</span>
                                            </div>
                                            <button type="button" onclick='openEditCriteriaModal(@json($k))' class="px-2 py-0.5 rounded bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-[10px] font-bold transition inline-flex items-center gap-1">
                                                <i data-lucide="edit-2" class="w-3 h-3"></i> Edit Subkriteria
                                            </button>
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @if ($k->atribut === 'cost')
                                        <span class="px-2.5 py-1 bg-rose-50 text-rose-700 border border-rose-200 rounded-full text-xs font-bold uppercase tracking-wider">
                                            Cost (Min)
                                        </span>
                                    @else
                                        <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-full text-xs font-bold uppercase tracking-wider">
                                            Benefit (Max)
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @if ($k->is_active)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span> Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-500">
                                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Nonaktif
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @if ($k->is_active)
                                        <div class="flex items-center justify-center gap-2">
                                            <button type="button" onclick="adjustWeight('{{ $k->id }}', -0.05)" class="w-7 h-7 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 flex items-center justify-center font-bold text-slate-700 transition">
                                                -
                                            </button>
                                            <div class="relative w-24">
                                                <input type="number" id="weight_{{ $k->id }}" name="bobot[{{ $k->id }}]" value="{{ $k->bobot }}" step="0.01" min="0" max="1" class="weight-input w-full text-center text-xs font-mono font-bold bg-white border border-slate-300 rounded-lg py-1 px-2 focus:ring-blue-500 focus:border-blue-500" oninput="updateTotal()">
                                                <span id="percent_{{ $k->id }}" class="absolute right-2 top-1.5 text-[10px] text-slate-400 font-bold pointer-events-none">
                                                    {{ round($k->bobot * 100) }}%
                                                </span>
                                            </div>
                                            <button type="button" onclick="adjustWeight('{{ $k->id }}', 0.05)" class="w-7 h-7 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 flex items-center justify-center font-bold text-slate-700 transition">
                                                +
                                            </button>
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400 italic">0% (Dinonaktifkan)</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <!-- Edit Kriteria Button -->
                                        <button type="button"
                                            onclick="openEditCriteriaModal({{ Js::from($k) }})"
                                            class="p-1.5 rounded-lg border border-blue-200 text-blue-700 hover:bg-blue-50 text-xs transition"
                                            title="Edit Kriteria &amp; Bobot">
                                            <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                                        </button>
                                        <!-- Toggle Active Button -->
                                        <button type="button" onclick="document.getElementById('toggleForm_{{ $k->id }}').submit();" class="p-1.5 rounded-lg border text-xs transition {{ $k->is_active ? 'border-amber-200 text-amber-700 hover:bg-amber-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50' }}" title="{{ $k->is_active ? 'Nonaktifkan Kriteria' : 'Aktifkan Kriteria' }}">
                                            <i data-lucide="{{ $k->is_active ? 'pause' : 'play' }}" class="w-3.5 h-3.5"></i>
                                        </button>
                                        <!-- Delete Button (Only for custom C5+ selain kriteria bawaan) -->
                                        @if (!in_array($k->kode_kriteria, ['C1', 'C2', 'C3', 'C4']) && !in_array($k->parameter_key, ['kebutuhan_unit_asal', 'formasi_jabatan']))
                                            <button type="button" onclick="if(confirm('Hapus kriteria {{ $k->nama_kriteria }}?')) document.getElementById('deleteForm_{{ $k->id }}').submit();" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition" title="Hapus Kriteria">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <!-- Footer Bar Simpan Pembobotan -->
            <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs text-slate-600">
                    Total Bobot Aktif: <span id="footerTotalBadge" class="font-mono font-extrabold {{ abs($totalBobot - 1.00) <= 0.01 ? 'text-emerald-600' : 'text-rose-600' }}">{{ round($totalBobot * 100) }}%</span>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" onclick="autoNormalize()" class="px-3.5 py-2 bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-300 rounded-lg text-xs font-bold transition flex items-center gap-1.5">
                        <i data-lucide="wand-2" class="w-3.5 h-3.5 text-amber-600"></i> Auto-Normalize 100%
                    </button>
                    <button type="submit" id="submitWeightsFooterBtn" {{ abs($totalBobot - 1.00) > 0.01 ? 'disabled' : '' }} class="px-5 py-2 bg-blue-700 hover:bg-blue-800 disabled:opacity-50 disabled:cursor-not-allowed text-white rounded-lg text-xs font-bold transition flex items-center gap-1.5 shadow-sm">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i> Simpan Pembobotan
                    </button>
                </div>
            </div>
        </div>
    </form>

    <!-- Hidden Individual Forms for Toggle & Delete -->
    @foreach ($kriteria as $k)
        <form id="toggleForm_{{ $k->id }}" method="POST" action="{{ route('master-kriteria.toggle', $k->id) }}" class="hidden">
            @csrf
        </form>
        @if (!in_array($k->kode_kriteria, ['C1', 'C2', 'C3', 'C4']))
            <form id="deleteForm_{{ $k->id }}" method="POST" action="{{ route('master-kriteria.destroy', $k->id) }}" class="hidden">
                @csrf
                @method('DELETE')
            </form>
        @endif
    @endforeach

</div>

<!-- Modal Tambah Kriteria Baru -->
<div id="addCriteriaModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center hidden p-4">
    <div class="bg-white rounded-2xl max-w-md w-full border border-slate-200 shadow-xl overflow-hidden animate-modal-pop">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50">
            <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                <i data-lucide="plus-circle" class="w-4 h-4 text-emerald-600"></i> Tambah Kriteria Baru
            </h3>
            <button type="button" onclick="closeAddCriteriaModal()" class="text-slate-400 hover:text-slate-600 p-1">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form method="POST" action="{{ route('master-kriteria.store') }}" class="p-5 space-y-4">
            @csrf

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Target Mode SPK <span class="text-rose-500">*</span></label>
                <select name="kategori_mode" required class="w-full text-xs border border-slate-300 rounded-lg p-2.5 focus:border-blue-500 focus:ring-blue-500">
                    <option value="pns_to_dinas" {{ $currentMode === 'pns_to_dinas' ? 'selected' : '' }}>Mode 1: PNS to Dinas (Pegawai Cari Kantor)</option>
                    <option value="dinas_to_pns" {{ $currentMode === 'dinas_to_pns' ? 'selected' : '' }}>Mode 2: Dinas to PNS (Dinas Cari Pegawai)</option>
                </select>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kriteria <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_kriteria" required placeholder="Contoh: Nilai SKP Kinerja Tahunan" class="w-full text-xs border border-slate-300 rounded-lg p-2.5 focus:border-blue-500 focus:ring-blue-500">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Parameter Key <span class="text-rose-500">*</span></label>
                    <input type="text" name="parameter_key" required placeholder="contoh: nilai_skp" class="w-full text-xs font-mono border border-slate-300 rounded-lg p-2.5 focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sifat Atribut <span class="text-rose-500">*</span></label>
                    <select name="atribut" required class="w-full text-xs border border-slate-300 rounded-lg p-2.5 focus:border-blue-500 focus:ring-blue-500">
                        <option value="benefit">Benefit (Makin Besar Makin Baik)</option>
                        <option value="cost">Cost (Makin Kecil Makin Baik)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Bobot Awal (0 - 1.0) <span class="text-rose-500">*</span></label>
                <input type="number" name="bobot" step="0.01" min="0" max="1" value="0.10" required class="w-full text-xs font-mono border border-slate-300 rounded-lg p-2.5 focus:border-blue-500 focus:ring-blue-500">
                <p class="text-[10px] text-slate-400 mt-1">Setelah disimpan, gunakan tombol Auto-Normalize 100% untuk membagi rata bobot.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan / Landasan Kebijakan</label>
                <textarea name="keterangan" rows="2" placeholder="Contoh: Evaluasi prestasi kinerja pegawai dari BKN..." class="w-full text-xs border border-slate-300 rounded-lg p-2.5 focus:border-blue-500 focus:ring-blue-500"></textarea>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeAddCriteriaModal()" class="px-4 py-2 border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-lg text-xs font-semibold transition">Batal</button>
                <button type="submit" class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-lg text-xs font-semibold shadow-sm transition">
                    Simpan Kriteria
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Kriteria & Bobot -->
<div id="editCriteriaModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center hidden p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full max-h-[90vh] flex flex-col border border-slate-200 shadow-xl overflow-hidden animate-modal-pop">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50 shrink-0">
            <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                <i data-lucide="edit-3" class="w-4 h-4 text-blue-600"></i> Edit Kriteria <span id="editKodeLabel" class="font-mono text-blue-700"></span>
            </h3>
            <button type="button" onclick="closeEditCriteriaModal()" class="text-slate-400 hover:text-slate-600 p-1">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form id="editCriteriaForm" method="POST" action="" class="p-5 space-y-4 overflow-y-auto">
            @csrf
            @method('PUT')

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Kriteria <span class="text-rose-500">*</span></label>
                <input type="text" name="nama_kriteria" id="edit_nama_kriteria" required class="w-full text-xs border border-slate-300 rounded-lg p-2.5 focus:border-blue-500 focus:ring-blue-500">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Parameter Key <span class="text-rose-500">*</span></label>
                    <input type="text" name="parameter_key" id="edit_parameter_key" required class="w-full text-xs font-mono border border-slate-300 rounded-lg p-2.5 focus:border-blue-500 focus:ring-blue-500">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sifat Atribut <span class="text-rose-500">*</span></label>
                    <select name="atribut" id="edit_atribut" required class="w-full text-xs border border-slate-300 rounded-lg p-2.5 focus:border-blue-500 focus:ring-blue-500">
                        <option value="benefit">Benefit (Makin Besar Makin Baik)</option>
                        <option value="cost">Cost (Makin Kecil Makin Baik)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Bobot Kepentingan (0 - 1.00) <span class="text-rose-500">*</span></label>
                <input type="number" name="bobot" id="edit_bobot" step="0.01" min="0" max="1" required class="w-full text-xs font-mono border border-slate-300 rounded-lg p-2.5 focus:border-blue-500 focus:ring-blue-500">
            </div>

            <!-- Subkriteria Dinamis: C1 Jarak (Radius Pencarian + Terdekat / Sedang / Terjauh) -->
            <div id="editSubJarakWrap" class="hidden p-3 rounded-xl bg-emerald-50 border border-emerald-200 space-y-2">
                <div class="text-xs font-bold text-emerald-900">Subkriteria C1: Radius Pencarian &amp; Batas Zona Jarak (Km)</div>
                <div>
                    <label class="block text-[10px] font-bold text-blue-800 mb-1">Radius Unit Kerja Terdekat Mode 1 (&le; Km)</label>
                    <input type="number" step="1" min="1" max="500" name="radius_terdekat_km"
                        value="{{ $mutasiRules['radius_terdekat_km'] ?? 10 }}"
                        class="w-full text-xs font-mono font-bold border border-blue-300 rounded-lg p-2 bg-white focus:border-blue-600 focus:ring-blue-600">
                    <p class="text-[10px] text-blue-700 mt-0.5">Menampilkan semua unit kerja dalam radius ini dari domisili PNS (misal: 10 km).</p>
                </div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-bold text-emerald-800 mb-1">Batas Jarak Terdekat (&lt; Km)</label>
                        <input type="number" step="0.5" min="0.5" max="200" name="jarak_dekat_max_km"
                            value="{{ $mutasiRules['jarak_dekat_max_km'] ?? 5 }}"
                            class="w-full text-xs font-mono font-bold border border-emerald-300 rounded-lg p-2 bg-white focus:border-emerald-600 focus:ring-emerald-600">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-rose-800 mb-1">Batas Jarak Terjauh (&gt; Km)</label>
                        <input type="number" step="0.5" min="1" max="500" name="jarak_jauh_min_km"
                            value="{{ $mutasiRules['jarak_jauh_min_km'] ?? 20 }}"
                            class="w-full text-xs font-mono font-bold border border-rose-300 rounded-lg p-2 bg-white focus:border-rose-600 focus:ring-rose-600">
                    </div>
                </div>
                <p class="text-[10px] text-emerald-800">Zona Sedang otomatis berada di antara batas Terdekat s/d Terjauh.</p>
            </div>

            <!-- Subkriteria Dinamis: Masa Jabatan -->
            <div id="editSubMasaJabatanWrap" class="hidden p-3 rounded-xl bg-blue-50 border border-blue-200 space-y-1.5">
                <label class="block text-xs font-bold text-blue-900">
                    Subkriteria: Batas Minimal Masa Jabatan (Tahun) <span class="text-rose-500">*</span>
                </label>
                <input type="number" step="0.5" min="0" max="20" name="min_masa_jabatan_tahun" id="edit_min_masa_jabatan_tahun"
                    value="{{ $mutasiRules['min_masa_jabatan_tahun'] ?? 2 }}"
                    class="w-full text-xs font-mono font-bold border border-blue-300 rounded-lg p-2 bg-white focus:border-blue-600 focus:ring-blue-600">
                <p class="text-[10px] text-blue-700">Syarat mutlak TMT Jabatan untuk mutasi dalam instansi (contoh: 2, 3, 5 tahun).</p>
            </div>

            <!-- Subkriteria Dinamis: Masa Kerja -->
            <div id="editSubMasaKerjaWrap" class="hidden p-3 rounded-xl bg-indigo-50 border border-indigo-200 space-y-1.5">
                <label class="block text-xs font-bold text-indigo-900">
                    Subkriteria: Batas Minimal Masa Kerja Keluar Kab. XYZ (Tahun) <span class="text-rose-500">*</span>
                </label>
                <input type="number" step="1" min="1" max="30" name="min_masa_kerja_keluar_tahun" id="edit_min_masa_kerja_keluar_tahun"
                    value="{{ $mutasiRules['min_masa_kerja_keluar_tahun'] ?? 5 }}"
                    class="w-full text-xs font-mono font-bold border border-indigo-300 rounded-lg p-2 bg-white focus:border-indigo-600 focus:ring-indigo-600">
                <p class="text-[10px] text-indigo-700">Batas minimal TMT CPNS jika mutasi keluar Kabupaten XYZ (contoh: 2, 3, 5 tahun).</p>
            </div>

            <!-- Subkriteria Dinamis: C5/C4 Kebutuhan Pegawai Unit Saat Ini -->
            <div id="editSubUnitAsalWrap" class="hidden p-3 rounded-xl bg-amber-50/70 border border-amber-200 space-y-2">
                <div class="text-xs font-bold text-slate-800">Subkriteria Kebutuhan Pegawai Unit Saat Ini (Persentase &amp; Skor)</div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-bold text-emerald-800 mb-1">Lengkap Min. (%)</label>
                        <input type="number" step="1" min="1" max="200" name="unit_lengkap_min_pct"
                            value="{{ $mutasiRules['unit_lengkap_min_pct'] ?? 100 }}"
                            class="w-full text-xs font-mono font-bold border border-emerald-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-emerald-800 mb-1">Skor Lengkap</label>
                        <input type="number" step="0.5" min="0.5" max="100" name="unit_lengkap_skor"
                            value="{{ $mutasiRules['unit_lengkap_skor'] ?? 3 }}"
                            class="w-full text-xs font-mono font-bold border border-emerald-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-amber-800 mb-1">Cukup Min. (%)</label>
                        <input type="number" step="1" min="1" max="100" name="unit_cukup_min_pct"
                            value="{{ $mutasiRules['unit_cukup_min_pct'] ?? 50 }}"
                            class="w-full text-xs font-mono font-bold border border-amber-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-amber-800 mb-1">Skor Cukup</label>
                        <input type="number" step="0.5" min="0.5" max="100" name="unit_cukup_skor"
                            value="{{ $mutasiRules['unit_cukup_skor'] ?? 2 }}"
                            class="w-full text-xs font-mono font-bold border border-amber-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-[10px] font-bold text-rose-800 mb-1">Skor Kurang (&lt; batas Cukup %)</label>
                        <input type="number" step="0.5" min="0.5" max="100" name="unit_kurang_skor"
                            value="{{ $mutasiRules['unit_kurang_skor'] ?? 1 }}"
                            class="w-full text-xs font-mono font-bold border border-rose-300 rounded-lg p-1.5 bg-white">
                    </div>
                </div>
            </div>

            <!-- Subkriteria Dinamis: Mode 1 C2 Formasi Jabatan (Benefit) -->
            <div id="editSubFormasiWrap" class="hidden p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 space-y-2">
                <div class="text-xs font-bold text-emerald-900">Subkriteria C2: Kuota Lowongan Formasi Jabatan (Benefit)</div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 mb-1">Batas Pas (&le; Lowong)</label>
                        <input type="number" step="1" min="1" max="100" name="formasi_pas_max_kuota"
                            value="{{ $mutasiRules['formasi_pas_max_kuota'] ?? 1 }}"
                            class="w-full text-xs font-mono font-bold border border-slate-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 mb-1">Skor Pas</label>
                        <input type="number" step="0.5" min="0.1" max="100" name="formasi_pas_skor"
                            value="{{ $mutasiRules['formasi_pas_skor'] ?? 1 }}"
                            class="w-full text-xs font-mono font-bold border border-slate-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-blue-800 mb-1">Batas Cukup (&le; Lowong)</label>
                        <input type="number" step="1" min="2" max="500" name="formasi_cukup_max_kuota"
                            value="{{ $mutasiRules['formasi_cukup_max_kuota'] ?? 3 }}"
                            class="w-full text-xs font-mono font-bold border border-blue-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-blue-800 mb-1">Skor Cukup</label>
                        <input type="number" step="0.5" min="0.1" max="100" name="formasi_cukup_skor"
                            value="{{ $mutasiRules['formasi_cukup_skor'] ?? 2 }}"
                            class="w-full text-xs font-mono font-bold border border-blue-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-[10px] font-bold text-emerald-800 mb-1">Skor Tersedia Banyak (&gt; Batas Cukup)</label>
                        <input type="number" step="0.5" min="0.1" max="100" name="formasi_banyak_skor"
                            value="{{ $mutasiRules['formasi_banyak_skor'] ?? 3 }}"
                            class="w-full text-xs font-mono font-bold border border-emerald-300 rounded-lg p-1.5 bg-white">
                    </div>
                </div>
            </div>

            <!-- Subkriteria Dinamis: Mode 1 C3 Kebutuhan Unit Tujuan (Cost) -->
            <div id="editSubUnitTujuanWrap" class="hidden p-3 rounded-xl bg-amber-50/70 border border-amber-200 space-y-2">
                <div class="text-xs font-bold text-amber-900">Subkriteria C3: Rasio Keterisian Unit Tujuan Bezetting/ABK (Cost)</div>
                <div class="grid grid-cols-2 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-bold text-rose-800 mb-1">Sangat Kurang (&le; %)</label>
                        <input type="number" step="1" min="1" max="100" name="unit_tujuan_sangat_kurang_max_pct"
                            value="{{ $mutasiRules['unit_tujuan_sangat_kurang_max_pct'] ?? 50 }}"
                            class="w-full text-xs font-mono font-bold border border-rose-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-rose-800 mb-1">Skor Sangat Kurang</label>
                        <input type="number" step="0.5" min="0.1" max="100" name="unit_tujuan_sangat_kurang_skor"
                            value="{{ $mutasiRules['unit_tujuan_sangat_kurang_skor'] ?? 1 }}"
                            class="w-full text-xs font-mono font-bold border border-rose-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-amber-800 mb-1">Kurang (&le; %)</label>
                        <input type="number" step="1" min="1" max="200" name="unit_tujuan_kurang_max_pct"
                            value="{{ $mutasiRules['unit_tujuan_kurang_max_pct'] ?? 75 }}"
                            class="w-full text-xs font-mono font-bold border border-amber-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-amber-800 mb-1">Skor Kurang</label>
                        <input type="number" step="0.5" min="0.1" max="100" name="unit_tujuan_kurang_skor"
                            value="{{ $mutasiRules['unit_tujuan_kurang_skor'] ?? 2 }}"
                            class="w-full text-xs font-mono font-bold border border-amber-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div class="col-span-2">
                        <label class="block text-[10px] font-bold text-emerald-800 mb-1">Skor Cukup (&gt; Batas Kurang %)</label>
                        <input type="number" step="0.5" min="0.1" max="100" name="unit_tujuan_cukup_skor"
                            value="{{ $mutasiRules['unit_tujuan_cukup_skor'] ?? 3 }}"
                            class="w-full text-xs font-mono font-bold border border-emerald-300 rounded-lg p-1.5 bg-white">
                    </div>
                </div>
                <p class="text-[10px] text-amber-800">Atribut Cost: skor terkecil (Sangat Kurang) paling diprioritaskan menerima mutasi masuk.</p>
            </div>

            <!-- Subkriteria Dinamis: Mode 1 C4 Kesesuaian Wilayah (Benefit) -->
            <div id="editSubWilayahM1Wrap" class="hidden p-3 rounded-xl bg-blue-50/70 border border-blue-200 space-y-2">
                <div class="text-xs font-bold text-blue-900">Subkriteria C4: Kesesuaian Wilayah Domisili PNS vs Unit Tujuan (Benefit)</div>
                <div class="grid grid-cols-3 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-bold text-slate-700 mb-1">Beda Kecamatan</label>
                        <input type="number" step="0.5" min="0.1" max="100" name="wilayah_m1_beda_kec_skor"
                            value="{{ $mutasiRules['wilayah_m1_beda_kec_skor'] ?? 1 }}"
                            class="w-full text-xs font-mono font-bold border border-slate-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-blue-800 mb-1">Kec. Sama, Desa Beda</label>
                        <input type="number" step="0.5" min="0.1" max="100" name="wilayah_m1_sama_kec_beda_desa_skor"
                            value="{{ $mutasiRules['wilayah_m1_sama_kec_beda_desa_skor'] ?? 2 }}"
                            class="w-full text-xs font-mono font-bold border border-blue-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-emerald-800 mb-1">Kec. &amp; Desa Sama</label>
                        <input type="number" step="0.5" min="0.1" max="100" name="wilayah_m1_sama_kec_desa_skor"
                            value="{{ $mutasiRules['wilayah_m1_sama_kec_desa_skor'] ?? 3 }}"
                            class="w-full text-xs font-mono font-bold border border-emerald-300 rounded-lg p-1.5 bg-white">
                    </div>
                </div>
                <p class="text-[10px] text-blue-800">Atribut Benefit: skor terbesar (Kecamatan &amp; Desa Sama) paling diprioritaskan.</p>
            </div>

            <!-- Subkriteria Dinamis: Mode 2 C4 Wilayah PNS (Cost) -->
            <div id="editSubWilayahM2Wrap" class="hidden p-3 rounded-xl bg-rose-50/70 border border-rose-200 space-y-2">
                <div class="text-xs font-bold text-rose-900">Subkriteria C4: Wilayah Domisili PNS terhadap Unit Saat Ini (Cost)</div>
                <div class="grid grid-cols-3 gap-2.5">
                    <div>
                        <label class="block text-[10px] font-bold text-rose-800 mb-1">Di luar Kabupaten</label>
                        <input type="number" step="0.5" min="0.1" max="100" name="wilayah_m2_luar_kab_skor"
                            value="{{ $mutasiRules['wilayah_m2_luar_kab_skor'] ?? 1 }}"
                            class="w-full text-xs font-mono font-bold border border-rose-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-amber-800 mb-1">Beda Kecamatan</label>
                        <input type="number" step="0.5" min="0.1" max="100" name="wilayah_m2_beda_kec_skor"
                            value="{{ $mutasiRules['wilayah_m2_beda_kec_skor'] ?? 2 }}"
                            class="w-full text-xs font-mono font-bold border border-amber-300 rounded-lg p-1.5 bg-white">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold text-emerald-800 mb-1">Satu Kecamatan</label>
                        <input type="number" step="0.5" min="0.1" max="100" name="wilayah_m2_satu_kec_skor"
                            value="{{ $mutasiRules['wilayah_m2_satu_kec_skor'] ?? 3 }}"
                            class="w-full text-xs font-mono font-bold border border-emerald-300 rounded-lg p-1.5 bg-white">
                    </div>
                </div>
                <p class="text-[10px] text-rose-800">Atribut Cost: skor terkecil (Di luar Kabupaten) paling diprioritaskan mutasi keluar.</p>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Keterangan / Landasan Kebijakan</label>
                <textarea name="keterangan" id="edit_keterangan" rows="2" class="w-full text-xs border border-slate-300 rounded-lg p-2.5 focus:border-blue-500 focus:ring-blue-500"></textarea>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button type="button" onclick="closeEditCriteriaModal()" class="px-4 py-2 border border-slate-300 text-slate-700 hover:bg-slate-50 rounded-lg text-xs font-semibold transition">Batal</button>
                <button type="submit" class="px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white rounded-lg text-xs font-semibold shadow-sm transition">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const inputs = document.querySelectorAll('.weight-input');
        const badge = document.getElementById('totalBadge');
        const bar = document.getElementById('totalBar');
        const msg = document.getElementById('statusMsg');
        const submitBtn = document.getElementById('submitWeightsBtn');
        const footerBadge = document.getElementById('footerTotalBadge');
        const submitFooterBtn = document.getElementById('submitWeightsFooterBtn');

        window.openAddCriteriaModal = function() {
            document.getElementById('addCriteriaModal').classList.remove('hidden');
        };

        window.closeAddCriteriaModal = function() {
            document.getElementById('addCriteriaModal').classList.add('hidden');
        };

        window.openEditCriteriaModal = function(item) {
            const form = document.getElementById('editCriteriaForm');
            form.action = `{{ url('/master-kriteria') }}/${item.id}`;
            document.getElementById('editKodeLabel').textContent = `[${item.kode_kriteria}]`;
            document.getElementById('edit_nama_kriteria').value = item.nama_kriteria || '';
            document.getElementById('edit_parameter_key').value = item.parameter_key || '';
            document.getElementById('edit_atribut').value = item.atribut || 'benefit';
            document.getElementById('edit_bobot').value = parseFloat(item.bobot || 0).toFixed(2);
            document.getElementById('edit_keterangan').value = item.keterangan || '';

            const paramKey = (item.parameter_key || '').toLowerCase();
            const subJarak = document.getElementById('editSubJarakWrap');
            const subJab = document.getElementById('editSubMasaJabatanWrap');
            const subKer = document.getElementById('editSubMasaKerjaWrap');
            const subUnit = document.getElementById('editSubUnitAsalWrap');
            const subFormasi = document.getElementById('editSubFormasiWrap');
            const subUnitTujuan = document.getElementById('editSubUnitTujuanWrap');
            const subWilayahM1 = document.getElementById('editSubWilayahM1Wrap');
            const subWilayahM2 = document.getElementById('editSubWilayahM2Wrap');
            if (subJarak) subJarak.classList.toggle('hidden', !paramKey.includes('jarak'));
            if (subJab) subJab.classList.toggle('hidden', !paramKey.includes('masa_jabatan'));
            if (subKer) subKer.classList.toggle('hidden', !paramKey.includes('masa_kerja'));
            if (subUnit) subUnit.classList.toggle('hidden', !paramKey.includes('kebutuhan_unit_asal'));
            if (subFormasi) subFormasi.classList.toggle('hidden', !paramKey.includes('formasi_jabatan'));
            if (subUnitTujuan) subUnitTujuan.classList.toggle('hidden', !paramKey.includes('kebutuhan_unit_tujuan'));
            if (subWilayahM1) subWilayahM1.classList.toggle('hidden', !paramKey.includes('kesesuaian_wilayah'));
            if (subWilayahM2) subWilayahM2.classList.toggle('hidden', !paramKey.includes('wilayah_pns'));

            document.getElementById('editCriteriaModal').classList.remove('hidden');
            if (window.lucide) lucide.createIcons();
        };

        window.closeEditCriteriaModal = function() {
            document.getElementById('editCriteriaModal').classList.add('hidden');
        };

        window.updateTotal = function() {
            let sum = 0;
            inputs.forEach(input => {
                const val = parseFloat(input.value) || 0;
                sum += val;
                
                const id = input.id.replace('weight_', '');
                const percentLabel = document.getElementById('percent_' + id);
                if (percentLabel) {
                    percentLabel.innerText = Math.round(val * 100) + '%';
                }
            });

            const total = Math.round(sum * 100) / 100;
            const percent = Math.round(total * 100);

            badge.innerText = percent + '% (' + total.toFixed(2) + ')';
            bar.style.width = Math.min(100, Math.max(0, percent)) + '%';
            if (footerBadge) footerBadge.innerText = percent + '%';

            if (total >= 0.99 && total <= 1.01) {
                badge.className = 'font-extrabold text-sm text-emerald-600 font-mono';
                bar.className = 'h-full bg-emerald-500 transition-all duration-300 rounded-full';
                msg.innerHTML = '<i data-lucide="check-circle" class="w-3.5 h-3.5 text-emerald-600"></i> <span class="text-emerald-700 font-semibold">Total kriteria aktif tepat 100%. Sesuai kaidah ilmiah TOPSIS.</span>';
                submitBtn.disabled = false;
                if (footerBadge) footerBadge.className = 'font-mono font-extrabold text-emerald-600';
                if (submitFooterBtn) submitFooterBtn.disabled = false;
            } else {
                badge.className = 'font-extrabold text-sm text-rose-600 font-mono animate-pulse';
                bar.className = 'h-full bg-rose-500 transition-all duration-300 rounded-full';
                msg.innerHTML = '<i data-lucide="alert-circle" class="w-3.5 h-3.5 text-rose-600"></i> <span class="text-rose-700 font-semibold">Total bobot saat ini ' + percent + '%. Wajib tepat 100% (1.00) agar formulir dapat disimpan.</span>';
                submitBtn.disabled = true;
                if (footerBadge) footerBadge.className = 'font-mono font-extrabold text-rose-600';
                if (submitFooterBtn) submitFooterBtn.disabled = true;
            }
            if (window.lucide) {
                lucide.createIcons();
            }
        };

        window.adjustWeight = function(id, delta) {
            const input = document.getElementById('weight_' + id);
            if (!input) return;
            let current = parseFloat(input.value) || 0;
            let next = Math.max(0, Math.min(1, Math.round((current + delta) * 100) / 100));
            input.value = next.toFixed(2);
            updateTotal();
        };

        window.autoNormalize = function() {
            let sum = 0;
            inputs.forEach(input => {
                sum += parseFloat(input.value) || 0;
            });
            if (sum <= 0) return;

            let runningSum = 0;
            inputs.forEach((input, index) => {
                if (index === inputs.length - 1) {
                    let lastVal = Math.round((1.00 - runningSum) * 100) / 100;
                    input.value = Math.max(0, lastVal).toFixed(2);
                } else {
                    let val = parseFloat(input.value) || 0;
                    let norm = Math.round((val / sum) * 100) / 100;
                    input.value = norm.toFixed(2);
                    runningSum += norm;
                }
            });
            updateTotal();
        };

        window.applyPreset = function(preset) {
            const kriteriaList = @json($kriteria);
            
            if (preset === 'three') {
                inputs.forEach(input => {
                    const id = parseInt(input.id.replace('weight_', ''));
                    const item = kriteriaList.find(k => k.id === id);
                    if (item) {
                        if (item.kode_kriteria === 'C1') input.value = '0.40';
                        else if (item.kode_kriteria === 'C2') input.value = '0.30';
                        else if (item.kode_kriteria === 'C4') input.value = '0.30';
                        else input.value = '0.00';
                    }
                });
            } else if (preset === 'four') {
                inputs.forEach(input => {
                    const id = parseInt(input.id.replace('weight_', ''));
                    const item = kriteriaList.find(k => k.id === id);
                    if (item) {
                        if (item.kode_kriteria === 'C1') input.value = '0.35';
                        else if (item.kode_kriteria === 'C2') input.value = '0.25';
                        else if (item.kode_kriteria === 'C3') input.value = '0.15';
                        else if (item.kode_kriteria === 'C4') input.value = '0.25';
                        else input.value = '0.00';
                    }
                });
            } else if (preset === 'five') {
                inputs.forEach(input => {
                    const id = parseInt(input.id.replace('weight_', ''));
                    const item = kriteriaList.find(k => k.id === id);
                    if (item) {
                        if (item.kode_kriteria === 'C1') input.value = '0.30';
                        else if (item.kode_kriteria === 'C2') input.value = '0.20';
                        else if (item.kode_kriteria === 'C3') input.value = '0.15';
                        else if (item.kode_kriteria === 'C4') input.value = '0.20';
                        else input.value = '0.15';
                    }
                });
            }
            updateTotal();
        };

        updateTotal();
    });
</script>
@endpush

