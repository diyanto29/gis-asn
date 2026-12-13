@extends('layouts.app')

@section('title', 'Sistem Pendukung Keputusan (SPK) TOPSIS')

@section('content')
<div class="space-y-6">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900">Sistem Pendukung Keputusan (SPK) TOPSIS</h1>
            <p class="text-sm text-slate-500 mt-1">
                Analisis pemeringkatan mutasi ASN berbasis spasial (GIS + OSRM) dan metode TOPSIS dalam satu halaman terpadu.
            </p>
        </div>
        <a href="{{ route('master-kriteria.index', ['mode' => $activeMode]) }}" class="px-3.5 py-2 bg-white hover:bg-slate-50 text-slate-700 border border-slate-300 rounded-lg text-xs font-semibold transition shadow-xs inline-flex items-center gap-1.5 self-start sm:self-center">
            <i data-lucide="sliders" class="w-4 h-4 text-blue-600"></i> Atur Kriteria &amp; Bobot
        </a>
    </div>

    <!-- Mode Switcher Tabs (1 Halaman SPK untuk Model 1, Model 2, & Riwayat Laporan) -->
    <div class="flex flex-wrap items-center gap-3 border-b border-slate-200 pb-3">
        <a href="{{ route('topsis.index', ['mode' => 'dinas_to_pns']) }}"
           class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition {{ $activeMode === 'dinas_to_pns' ? 'bg-indigo-700 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-50 border border-slate-200' }}">
            <i data-lucide="building-2" class="w-4 h-4"></i>
            <span>Model 1 : Unit Kerja Cari PNS</span>
        </a>
        <a href="{{ route('topsis.index', ['mode' => 'pns_to_dinas']) }}"
           class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition {{ $activeMode === 'pns_to_dinas' ? 'bg-blue-700 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-50 border border-slate-200' }}">
            <i data-lucide="user-check" class="w-4 h-4"></i>
            <span>Model 2 : PNS Cari Unit Kerja</span>
        </a>
        <a href="{{ route('topsis.index', ['mode' => 'riwayat']) }}"
           class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition {{ $activeMode === 'riwayat' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-50 border border-slate-200' }}">
            <i data-lucide="file-spreadsheet" class="w-4 h-4"></i>
            <span>Riwayat &amp; Laporan (PDF / Excel)</span>
            <span class="px-1.5 py-0.5 rounded text-[10px] font-mono {{ $activeMode === 'riwayat' ? 'bg-emerald-800 text-white' : 'bg-slate-100 text-slate-700' }}">
                {{ $riwayatTopsisCount ?? 0 }}
            </span>
        </a>
    </div>

    <!-- Alert Notifikasi -->
    @if (session('success'))
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm flex items-center gap-3">
            <i data-lucide="check-circle-2" class="w-5 h-5 text-emerald-600 shrink-0"></i>
            <div class="font-medium">{{ session('success') }}</div>
        </div>
    @endif
    @if (session('error'))
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm flex items-center gap-3">
            <i data-lucide="alert-circle" class="w-5 h-5 text-rose-600 shrink-0"></i>
            <div class="font-medium">{{ session('error') }}</div>
        </div>
    @endif

    {{-- ===================================================================== --}}
    {{-- MODE 1: PNS -> DINAS (5 KRITERIA)                                     --}}
    {{-- ===================================================================== --}}
    @if ($activeMode === 'pns_to_dinas')

        <!-- Selector Pegawai PNS -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4">
            <form method="GET" action="{{ route('topsis.index') }}" class="space-y-4">
                <input type="hidden" name="mode" value="pns_to_dinas">
                <div class="flex flex-col lg:flex-row lg:items-end gap-3">
                    <div class="flex-1 min-w-0">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Pilih Pegawai PNS (Target Pemohon Rotasi) <span class="text-rose-500">*</span>
                        </label>
                        <select name="asn_id" required class="searchable-select w-full max-w-full text-sm rounded-xl border-slate-300 focus:border-blue-600 focus:ring-blue-600 p-2.5 border bg-white shadow-2xs" placeholder="-- Cari Nama / NIP Pegawai PNS --">
                            <option value="">-- Pilih salah satu Pegawai PNS --</option>
                            @foreach ($asnList as $a)
                                <option value="{{ $a->id }}" {{ (string)$a->id === (string)request('asn_id') ? 'selected' : '' }}>
                                    {{ $a->nama }} ({{ $a->nip }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full sm:w-44 lg:w-44 shrink-0">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Radius Unit (C1)</label>
                        <select name="radius" class="w-full text-xs font-semibold rounded-xl border-slate-300 focus:border-blue-600 focus:ring-blue-600 p-2.5 border bg-white h-[42px]">
                            <option value="{{ $defaultRadiusKm ?? 10 }}" {{ (string)($radiusParam ?? 10) === (string)($defaultRadiusKm ?? 10) ? 'selected' : '' }}>Subkriteria (&le; {{ $defaultRadiusKm ?? 10 }} km)</option>
                            <option value="5" {{ (string)($radiusParam ?? '') === '5' ? 'selected' : '' }}>&le; 5 km</option>
                            <option value="10" {{ (string)($radiusParam ?? '') === '10' && (string)($defaultRadiusKm ?? 10) !== '10' ? 'selected' : '' }}>&le; 10 km</option>
                            <option value="20" {{ (string)($radiusParam ?? '') === '20' ? 'selected' : '' }}>&le; 20 km</option>
                            <option value="50" {{ (string)($radiusParam ?? '') === '50' ? 'selected' : '' }}>&le; 50 km</option>
                            <option value="all" {{ (string)($radiusParam ?? '') === 'all' ? 'selected' : '' }}>Semua Unit Kerja</option>
                        </select>
                    </div>
                    <div class="w-full sm:w-40 lg:w-40 shrink-0">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5" title="Tanggal acuan perhitungan Masa Jabatan & Masa Kerja (Cut-Off)">
                            Tanggal Cut-Off
                        </label>
                        <input type="date" name="tanggal_cutoff" value="{{ $cutOffDate ?? date('Y-m-d') }}"
                            class="w-full text-xs font-semibold font-mono rounded-xl border-slate-300 focus:border-blue-600 focus:ring-blue-600 px-2.5 py-2 border bg-white h-[42px]">
                    </div>
                    <button type="submit" class="px-5 py-2.5 bg-blue-700 hover:bg-blue-800 text-white rounded-xl text-xs font-bold transition shadow-xs flex items-center justify-center gap-2 shrink-0 h-[42px] whitespace-nowrap">
                        <i data-lucide="play-circle" class="w-4 h-4"></i> Jalankan SPK
                    </button>
                </div>
            </form>

            @if ($selectedAsn)
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
                <div>
                    <span class="text-slate-400 block font-semibold text-[10px] uppercase">Nama &amp; NIP Pegawai</span>
                    <span class="font-bold text-slate-900 text-sm block mt-0.5">{{ $selectedAsn->nama }}</span>
                    <span class="font-mono text-slate-500 text-[11px]">{{ $selectedAsn->nip }} &bull; Gol. {{ $selectedAsn->pangkat_golongan }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block font-semibold text-[10px] uppercase">Jabatan, Jenis &amp; Kelas</span>
                    <span class="font-semibold text-slate-800 block mt-0.5">{{ $selectedAsn->jabatan }}</span>
                    <div class="flex flex-wrap items-center gap-1 mt-1">
                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold uppercase {{ $selectedAsn->jenis_jabatan === 'fungsional' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-700 border border-slate-200' }}">
                            {{ $selectedAsn->jenis_jabatan }}
                        </span>
                        @if($selectedAsn->masterJabatan?->kelas_jabatan)
                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                            Kelas {{ $selectedAsn->masterJabatan->kelas_jabatan }}
                        </span>
                        @endif
                    </div>
                </div>
                <div>
                    <span class="text-slate-400 block font-semibold text-[10px] uppercase">Unit Kerja Saat Ini (C4 &bull; Hak Prerogatif)</span>
                    <span class="font-bold text-blue-900 block mt-0.5">{{ $selectedAsn->unitSaatIni->nama_unit ?? '-' }}</span>
                    @if($unitAsalEval)
                    <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                        <span class="px-1.5 py-0.5 rounded border font-bold text-[10px] {{ $unitAsalEval['badge_class'] }}">
                            {{ $unitAsalEval['status'] }} ({{ $unitAsalEval['persentase'] }}%)
                        </span>
                        <span class="text-slate-500">Bez: <strong>{{ $unitAsalEval['bezetting'] }}</strong> / ABK: <strong>{{ $unitAsalEval['abk'] }}</strong> / Lowong: <strong>{{ $unitAsalEval['lowong'] }}</strong></span>
                    </div>
                    @endif
                </div>
                <div>
                    <span class="text-slate-400 block font-semibold text-[10px] uppercase">Syarat Mutlak Masa Jabatan &amp; Masa Kerja</span>
                    <div class="mt-0.5 flex items-center gap-1.5">
                        <span class="font-semibold text-slate-800">Jabatan: <strong>{{ number_format($kelayakan['masa_jabatan_tahun'] ?? 0, 1) }} Thn</strong></span>
                        @if($kelayakan && $kelayakan['masa_jabatan_ok'])
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Memenuhi (&ge;{{ $kelayakan['min_masa_jabatan_tahun'] }} Th)</span>
                        @else
                            <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">Belum (&lt;{{ $kelayakan['min_masa_jabatan_tahun'] ?? 2 }} Th)</span>
                        @endif
                    </div>
                    <span class="text-slate-500 text-[11px] block mt-0.5">Masa Kerja: <strong>{{ number_format($kelayakan['masa_kerja_tahun'] ?? 0, 1) }} Thn</strong> &bull; Jarak: {{ number_format($selectedAsn->jarak_ke_kantor_km, 1) }} km</span>
                </div>
            </div>

            @if($kelayakan && !$kelayakan['masa_jabatan_ok'])
            <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start gap-2.5">
                <i data-lucide="shield-alert" class="w-4 h-4 text-rose-600 shrink-0 mt-0.5"></i>
                <div>
                    <div class="font-bold">Catatan Syarat Mutlak Masa Jabatan (Poin 3):</div>
                    <div class="mt-0.5">{{ $kelayakan['alasan_tidak_layak'] }} Simulasi pemeringkatan TOPSIS tetap ditampilkan sebagai bahan evaluasi.</div>
                </div>
            </div>
            @endif

            @if($filterSummary)
            <div class="p-3 rounded-xl {{ !empty($filterSummary['fallback_used']) ? 'bg-amber-50 border-amber-200 text-amber-900' : 'bg-blue-50/70 border-blue-200 text-blue-900' }} border text-xs flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <i data-lucide="radar" class="w-4 h-4 shrink-0"></i>
                    <span>
                        @if(!empty($filterSummary['fallback_used']))
                            <strong>Info Radius:</strong> Tidak ada unit kerja dalam {{ $filterSummary['radius_label'] }} (unit terdekat: {{ number_format($filterSummary['nearest_km'], 1) }} km) — menampilkan seluruh <strong>{{ $filterSummary['unit_dalam_radius'] }} unit kerja</strong>.
                        @else
                            <strong>Pencarian {{ $filterSummary['radius_label'] }}:</strong> Menampilkan <strong>{{ $filterSummary['unit_dalam_radius'] }}</strong> dari {{ $filterSummary['total_unit_lain'] }} unit kerja terdekat ({{ $filterSummary['unit_cocok_formasi'] }} unit memiliki formasi cocok &amp; tersedia).
                        @endif
                    </span>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-blue-700 text-white font-bold text-[11px]">
                    {{ $filterSummary['unit_dalam_radius'] }} Unit Teranalisis TOPSIS
                </span>
            </div>
            @endif
            @endif
        </div>

        <!-- Panel Kriteria Aktif Mode 1 -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs">
            <div class="flex items-center justify-between mb-3">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                    <i data-lucide="check-square" class="w-4 h-4 text-emerald-600"></i> {{ $kriteriaModels->count() }} Kriteria Penilaian SPK Model 2 : PNS Cari Unit Kerja (Total Bobot: {{ round($kriteriaModels->sum('bobot') * 100) }}%)
                </div>
            </div>
            <div class="grid grid-cols-2 {{ $kriteriaModels->count() >= 5 ? 'sm:grid-cols-5' : 'sm:grid-cols-4' }} gap-2">
                @foreach ($kriteriaModels as $k)
                    <div class="p-2.5 rounded-lg border border-slate-200 bg-slate-50/50">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-bold text-xs text-blue-900">{{ $k->kode_kriteria }}</span>
                            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold uppercase {{ $k->atribut === 'cost' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $k->atribut }}
                            </span>
                        </div>
                        <div class="font-semibold text-slate-800 text-[11px] mt-1 truncate" title="{{ $k->nama_kriteria }}">{{ $k->nama_kriteria }}</div>
                        <div class="text-[10px] text-slate-500 mt-0.5">Bobot: <strong>{{ round($k->bobot * 100) }}%</strong></div>
                    </div>
                @endforeach
            </div>
        </div>

        @if ($selectedAsn && count($ranked) > 0)
        <!-- Action Bar Simpan Riwayat Laporan & Hide/Show Hasil -->
        <div class="bg-white rounded-xl border border-slate-200 px-5 py-3 shadow-xs flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-slate-600 flex flex-wrap items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                <span>Hasil TOPSIS siap: <strong>{{ count($ranked) }} unit</strong> teranalisis.</span>
                <span class="px-2 py-0.5 rounded-full bg-blue-50 text-blue-700 border border-blue-200 font-mono font-bold text-[10px]">
                    Cut-Off: {{ \Carbon\Carbon::parse($cutOffDate ?? date('Y-m-d'))->format('d/m/Y') }}
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="toggleHasilSpk('hasilMode1Wrap', this)"
                    class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5">
                    <i data-lucide="eye-off" class="w-3.5 h-3.5"></i> <span>Sembunyikan Peta &amp; Ranking</span>
                </button>
                <form method="POST" action="{{ route('topsis.simpan-riwayat') }}" class="inline">
                    @csrf
                    <input type="hidden" name="mode" value="pns_to_dinas">
                    <input type="hidden" name="asn_id" value="{{ $selectedAsn->id }}">
                    <input type="hidden" name="radius" value="{{ $radiusParam ?? ($defaultRadiusKm ?? 10) }}">
                    <input type="hidden" name="tanggal_cutoff" value="{{ $cutOffDate ?? date('Y-m-d') }}">
                    <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-xs inline-flex items-center gap-1.5">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i> Simpan ke Laporan (PDF / Excel)
                    </button>
                </form>
            </div>
        </div>

        <div id="hasilMode1Wrap" class="space-y-6">
        <!-- Peta Spasial Rekomendasi PNS -> Dinas -->
        <div id="mapSection" class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <i data-lucide="map" class="w-4 h-4 text-blue-700"></i>
                    <h3 class="font-bold text-slate-900 text-sm">Peta Rekomendasi Penempatan — {{ $selectedAsn->nama }}</h3>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-600">
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-rose-600 inline-block"></span> Domisili PNS</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-slate-500 inline-block"></span> Kantor Asal</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-600 inline-block"></span> Top 10 Dinas Rekomendasi</span>
                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-rose-200 text-rose-700 font-semibold cursor-pointer hover:bg-rose-50 transition select-none">
                        <input type="checkbox" id="toggleHaversineMap1" onchange="syncHaversineLine1()" class="rounded border-rose-300 text-rose-600 focus:ring-rose-500 w-3.5 h-3.5">
                        <span>Garis Haversine</span>
                    </label>
                </div>
            </div>
            <div id="spkMapPnsToDinas" style="height: 400px;" class="w-full relative z-0"></div>
        </div>

        <!-- Tabel Hasil Ranking Mode 1 -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                        <i data-lucide="award" class="w-4 h-4 text-amber-500"></i> Matriks Rekomendasi Penempatan Terbaik untuk {{ $selectedAsn->nama }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Hasil pemeringkatan Euclidean TOPSIS terhadap <strong>{{ count($ranked) }}</strong> alternatif Unit Kerja yang lolos syarat mutlak.
                    </p>
                </div>
                <div class="text-xs text-slate-500">
                    Peringkat Tertinggi: Nilai Preferensi <strong>V<sub>i</sub> Terbesar</strong>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600 datatable-custom">
                    <thead class="bg-slate-50 text-slate-700 text-xs uppercase font-semibold border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3.5 text-center w-12 no-sort">Rank</th>
                            <th class="px-4 py-3.5">Unit Kerja Tujuan</th>
                            <th class="px-4 py-3.5 text-right">C1: Jarak OSRM (km)</th>
                            <th class="px-4 py-3.5 text-right">Jarak Haversine</th>
                            <th class="px-4 py-3.5 text-center">C2: Formasi Jabatan</th>
                            <th class="px-4 py-3.5 text-center">C3: Kebutuhan Pegawai</th>
                            <th class="px-4 py-3.5 text-center">C4: Wilayah</th>
                            <th class="px-4 py-3.5 text-center font-mono font-bold text-blue-900">Nilai V<sub>i</sub></th>
                            <th class="px-4 py-3.5 text-center no-sort">Peta</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($ranked as $item)
                            <tr class="table-row-standard group">
                                <td class="px-4 py-3.5 text-center font-bold">
                                    @if ($item['rank'] === 1)
                                        <span class="w-6 h-6 rounded-full bg-amber-500 text-white inline-flex items-center justify-center font-extrabold text-xs shadow-xs">1</span>
                                    @elseif ($item['rank'] === 2)
                                        <span class="w-6 h-6 rounded-full bg-slate-400 text-white inline-flex items-center justify-center font-bold text-xs">2</span>
                                    @elseif ($item['rank'] === 3)
                                        <span class="w-6 h-6 rounded-full bg-amber-700 text-white inline-flex items-center justify-center font-bold text-xs">3</span>
                                    @else
                                        <span class="text-xs text-slate-500 font-mono">{{ $item['rank'] }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-slate-900 group-hover:text-blue-700 transition">{{ $item['unit']->nama_unit ?? 'Unit Kerja' }}</div>
                                    <span class="inline-block mt-0.5 px-1.5 py-0.2 bg-slate-100 text-slate-600 rounded text-[10px] font-medium">{{ $item['unit']->kategori ?? 'OPD' }}</span>
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap text-xs">
                                    <div class="font-bold text-blue-800">{{ number_format($item['jarak_baru_km'], 2) }} km</div>
                                    @if (!empty($item['durasi_menit']))
                                        <div class="text-[10px] text-slate-500">~{{ $item['durasi_menit'] }} mnt (OSRM)</div>
                                    @elseif ($item['hemat_jarak_km'] > 0)
                                        <div class="text-[10px] font-bold text-emerald-600">+{{ number_format($item['hemat_jarak_km'], 2) }} km hemat</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap text-xs">
                                    <div class="font-semibold text-slate-700">{{ number_format($item['haversine_km'] ?? 0, 2) }} km</div>
                                    <div class="text-[10px] text-slate-400">Garis Lurus</div>
                                </td>
                                <td class="px-4 py-3.5 text-center text-xs">
                                    @php $fe = $item['formasi_eval'] ?? null; @endphp
                                    @if ($fe)
                                        <span class="inline-block px-2 py-0.5 rounded-full font-bold border text-[10px] {{ $fe['badge_class'] }}">
                                            {{ $fe['kuota_cocok'] ?? 0 }} Lowong (Skor {{ (int)($fe['skor'] ?? 0) }})
                                        </span>
                                        @if (!empty($fe['labels']))
                                            <div class="mt-1 flex flex-wrap justify-center gap-1">
                                                @foreach ($fe['labels'] as $fl)
                                                    <span class="px-1.5 py-0.5 rounded font-medium bg-blue-50 text-blue-700 border border-blue-200 text-[10px]">{{ $fl }}</span>
                                                @endforeach
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center text-xs">
                                    @php $ke = $item['kebutuhan_tujuan_eval'] ?? null; @endphp
                                    @if ($ke)
                                        <span class="px-2 py-0.5 rounded-full font-bold border text-[10px] {{ $ke['badge_class'] }}">
                                            {{ $ke['status'] }} (Skor {{ (int)($ke['skor'] ?? 0) }})
                                        </span>
                                        <div class="text-[10px] text-slate-400 mt-0.5">Bez {{ $ke['bezetting'] }} / ABK {{ $ke['abk'] }} ({{ $ke['persentase'] }}%)</div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center text-xs">
                                    @php $we = $item['wilayah_eval'] ?? null; @endphp
                                    @if ($we)
                                        <span class="px-2 py-0.5 rounded-full font-bold border text-[10px] {{ $we['badge_class'] }}">
                                            {{ $we['label'] }} (Skor {{ (int)($we['skor'] ?? 0) }})
                                        </span>
                                        <div class="text-[10px] text-slate-400 mt-0.5">{{ $we['unit_desa'] }} / {{ $we['unit_kec'] }}</div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center font-mono font-bold text-xs text-blue-900">{{ number_format($item['vi'], 4) }}</td>
                                <td class="px-4 py-3.5 text-center">
                                    <button type="button"
                                        onclick="focusUnitOnMap({{ $item['unit']->kantor_lat ?? 0 }}, {{ $item['unit']->kantor_lng ?? 0 }}, {{ json_encode($item['unit']->nama_unit ?? 'Unit Kerja') }}, {{ $item['rank'] }}, '{{ number_format($item['jarak_baru_km'], 2) }}', '{{ number_format($item['vi'], 4) }}')"
                                        class="px-3 py-1.5 bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 hover:border-emerald-600 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1 shadow-2xs">
                                        <i data-lucide="map-pin" class="w-3.5 h-3.5"></i> Lihat Peta
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tombol & Panel Rincian Perhitungan TOPSIS -->
        @include('topsis._perhitungan-topsis')
        </div>

        @endif

    {{-- ===================================================================== --}}
    {{-- TAB 3: RIWAYAT & LAPORAN TOPSIS (PDF / EXCEL)                         --}}
    {{-- ===================================================================== --}}
    @elseif ($activeMode === 'riwayat')

        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                        <i data-lucide="file-spreadsheet" class="w-4 h-4 text-emerald-700"></i>
                        Arsip Riwayat Perhitungan TOPSIS &amp; Laporan (PDF / Excel)
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Seluruh hasil eksekusi TOPSIS yang disimpan ke database dapat dicetak menjadi laporan resmi PDF atau diunduh ke Microsoft Excel.
                    </p>
                </div>
                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold">
                    {{ count($riwayatTopsisList ?? []) }} Laporan Tersimpan
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600 {{ count($riwayatTopsisList ?? []) > 0 ? 'datatable-custom' : '' }}">
                    <thead class="bg-slate-50 text-slate-700 uppercase font-semibold border-b border-slate-200 text-[11px]">
                        <tr>
                            <th class="px-4 py-3.5">Tanggal</th>
                            <th class="px-4 py-3.5">Mode SPK</th>
                            <th class="px-4 py-3.5">Target (PNS / Dinas)</th>
                            <th class="px-4 py-3.5 text-center">Alternatif</th>
                            <th class="px-4 py-3.5">Peringkat #1 (Terbaik)</th>
                            <th class="px-4 py-3.5 text-center">Operator</th>
                            <th class="px-4 py-3.5 text-center no-sort">Export &amp; Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($riwayatTopsisList ?? [] as $rw)
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-4 py-3.5 whitespace-nowrap font-mono text-[11px] text-slate-700">
                                    <div>{{ $rw->created_at->format('d/m/Y') }}</div>
                                    <div class="text-slate-400">{{ $rw->created_at->format('H:i') }} WIB</div>
                                </td>
                                <td class="px-4 py-3.5 whitespace-nowrap">
                                    @if ($rw->mode === 'dinas_to_pns')
                                        <span class="px-2 py-0.5 rounded-full font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 text-[10px]">Model 1 : Unit Kerja Cari PNS</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-full font-bold bg-blue-50 text-blue-700 border border-blue-200 text-[10px]">Model 2 : PNS Cari Unit Kerja</span>
                                    @endif
                                    @if ($rw->radius_label)
                                        <div class="text-[10px] text-slate-400 mt-0.5">{{ $rw->radius_label }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-slate-900">{{ $rw->target_label }}</div>
                                    @if ($rw->target_sublabel)
                                        <div class="text-[11px] text-slate-500">{{ $rw->target_sublabel }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center font-mono font-bold text-slate-700">
                                    {{ $rw->total_alternatif }}
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-emerald-800">{{ $rw->top1_label ?? '-' }}</div>
                                    @if ($rw->top1_vi !== null)
                                        <div class="text-[10px] font-mono text-blue-700">V<sub>i</sub> = {{ number_format($rw->top1_vi, 4) }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center text-[11px] text-slate-500">
                                    {{ $rw->user->name ?? 'Admin' }}
                                </td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <a href="{{ route('topsis.laporan.pdf', $rw->id) }}" target="_blank"
                                           class="px-2.5 py-1.5 bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 hover:border-rose-600 rounded-lg text-[11px] font-bold transition inline-flex items-center gap-1">
                                            <i data-lucide="file-text" class="w-3.5 h-3.5"></i> PDF
                                        </a>
                                        <a href="{{ route('topsis.laporan.excel', $rw->id) }}"
                                           class="px-2.5 py-1.5 bg-emerald-50 hover:bg-emerald-600 text-emerald-700 hover:text-white border border-emerald-200 hover:border-emerald-600 rounded-lg text-[11px] font-bold transition inline-flex items-center gap-1">
                                            <i data-lucide="file-spreadsheet" class="w-3.5 h-3.5"></i> Excel
                                        </a>
                                        <form method="POST" action="{{ route('topsis.laporan.destroy', $rw->id) }}" class="inline" onsubmit="return confirm('Hapus arsip laporan TOPSIS ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition" title="Hapus Riwayat">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-slate-400">
                                    Belum ada hasil perhitungan TOPSIS yang disimpan. Jalankan Model 1 atau Model 2 lalu klik <strong>Simpan ke Laporan (PDF / Excel)</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    {{-- ===================================================================== --}}
    {{-- MODE 2: DINAS -> PNS (4 KRITERIA)                                     --}}
    {{-- ===================================================================== --}}
    @else

        <!-- Selector Dinas / Unit Kerja -->
        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-xs space-y-4">
            <form method="GET" action="{{ route('topsis.index') }}" class="space-y-4">
                <input type="hidden" name="mode" value="dinas_to_pns">
                <div class="flex flex-col lg:flex-row lg:items-end gap-3">
                    <div class="flex-1 min-w-0">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                            Pilih Dinas / Unit Kerja (Menampilkan PNS pada Unit Tersebut) <span class="text-rose-500">*</span>
                        </label>
                        <select name="unit_id" required class="searchable-select w-full max-w-full text-sm rounded-xl border-slate-300 focus:border-blue-600 focus:ring-blue-600 p-2.5 border bg-white shadow-2xs" placeholder="-- Cari Nama Dinas / Unit Kerja --">
                            <option value="">-- Pilih salah satu Unit Kerja / Instansi --</option>
                            @foreach ($unitList as $u)
                                <option value="{{ $u->id }}" {{ (string)$u->id === (string)request('unit_id') ? 'selected' : '' }}>
                                    {{ $u->nama_unit }} [{{ $u->kategori }}]
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full sm:w-40 lg:w-40 shrink-0">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5" title="Tanggal acuan perhitungan Masa Jabatan (C2) & Masa Kerja (C3)">
                            Tanggal Cut-Off
                        </label>
                        <input type="date" name="tanggal_cutoff" value="{{ $cutOffDate ?? date('Y-m-d') }}"
                            class="w-full text-xs font-semibold font-mono rounded-xl border-slate-300 focus:border-indigo-600 focus:ring-indigo-600 px-2.5 py-2 border bg-white h-[42px]">
                    </div>
                    <button type="submit" class="px-5 py-2.5 bg-indigo-700 hover:bg-indigo-800 text-white rounded-xl text-xs font-bold transition shadow-xs flex items-center justify-center gap-2 shrink-0 h-[42px] whitespace-nowrap">
                        <i data-lucide="play-circle" class="w-4 h-4"></i> Jalankan SPK
                    </button>
                </div>
            </form>

            @if ($selectedUnit)
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
                <div>
                    <span class="text-slate-400 block font-semibold text-[10px] uppercase">Nama Unit Kerja</span>
                    <span class="font-bold text-slate-900 text-sm block mt-0.5">{{ $selectedUnit->nama_unit }}</span>
                    <span class="inline-block px-2 py-0.5 mt-1 rounded text-[10px] font-bold bg-slate-200 text-slate-800">{{ $selectedUnit->kategori }}</span>
                </div>
                <div>
                    <span class="text-slate-400 block font-semibold text-[10px] uppercase">Bezetting vs ABK (Agregat Formasi)</span>
                    <span class="font-semibold text-slate-800 block mt-0.5">Bezetting: <strong>{{ $unitTujuanEval['bezetting'] ?? 0 }}</strong> &bull; ABK: <strong>{{ $unitTujuanEval['abk'] ?? 0 }}</strong></span>
                    <span class="text-slate-500 text-[11px]">Lowong: <strong>{{ $unitTujuanEval['lowong'] ?? 0 }}</strong> ({{ $unitTujuanEval['persentase'] ?? 0 }}%)</span>
                </div>
                <div>
                    <span class="text-slate-400 block font-semibold text-[10px] uppercase">Status Kebutuhan Pegawai (C4)</span>
                    @if($unitTujuanEval)
                    <span class="inline-block px-2 py-0.5 mt-0.5 rounded border font-bold text-[10px] {{ $unitTujuanEval['badge_class'] }}">
                        {{ $unitTujuanEval['status'] }} ({{ $unitTujuanEval['persentase'] }}%)
                    </span>
                    @endif
                    <span class="text-[11px] text-slate-500 block mt-1">Formasi Lowong: <strong>{{ $openFormasiUnit->count() }} Jabatan</strong> ({{ $openFormasiUnit->sum('kuota_lowong') }} kursi)</span>
                </div>
                <div>
                    <span class="text-slate-400 block font-semibold text-[10px] uppercase">Titik Koordinat Kantor</span>
                    <span class="font-mono text-slate-700 block mt-0.5">Lat: {{ number_format($selectedUnit->kantor_lat, 5) }}</span>
                    <span class="font-mono text-slate-700 block">Lng: {{ number_format($selectedUnit->kantor_lng, 5) }}</span>
                </div>
            </div>

            @if($filterSummary)
            <div class="p-3 rounded-xl {{ $filterSummary['lolos_syarat_mutlak'] > 0 ? 'bg-indigo-50/70 border-indigo-200 text-indigo-900' : 'bg-amber-50 border-amber-200 text-amber-900' }} border text-xs flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <i data-lucide="filter" class="w-4 h-4 shrink-0"></i>
                    <span>
                        <strong>Pegawai PNS di {{ $selectedUnit->nama_unit }}:</strong>
                        Total <strong>{{ $filterSummary['total_pns_unit'] }} PNS</strong> &rarr;
                        <strong>{{ $filterSummary['lolos_syarat_mutlak'] }} PNS lolos</strong> syarat mutlak Masa Jabatan &ge; {{ $filterSummary['min_masa_jabatan_tahun'] }} Thn
                        (Belum memenuhi &lt; {{ $filterSummary['min_masa_jabatan_tahun'] }} Thn: {{ $filterSummary['gugur_masa_jabatan'] }} PNS).
                    </span>
                </div>
            </div>
            @endif
            @endif
        </div>

        <!-- Panel 4 Kriteria Aktif Mode 2 -->
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-xs">
            <div class="flex items-center justify-between mb-3">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                    <i data-lucide="check-square" class="w-4 h-4 text-indigo-600"></i> 4 Kriteria Penilaian SPK Model 1 : Unit Kerja Cari PNS (Total Bobot: {{ round($kriteriaModels->sum('bobot') * 100) }}%)
                </div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach ($kriteriaModels as $k)
                    <div class="p-2.5 rounded-lg border border-slate-200 bg-slate-50/50">
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-bold text-xs text-indigo-900">{{ $k->kode_kriteria }}</span>
                            <span class="px-1.5 py-0.2 rounded text-[9px] font-bold uppercase {{ $k->atribut === 'cost' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $k->atribut }}
                            </span>
                        </div>
                        <div class="font-semibold text-slate-800 text-[11px] mt-1 truncate" title="{{ $k->nama_kriteria }}">{{ $k->nama_kriteria }}</div>
                        <div class="text-[10px] text-slate-500 mt-0.5">Bobot: <strong>{{ round($k->bobot * 100) }}%</strong></div>
                    </div>
                @endforeach
            </div>
        </div>

        @if ($selectedUnit && count($ranked) > 0)
        <!-- Action Bar Simpan Riwayat Laporan & Hide/Show Hasil Mode 2 -->
        <div class="bg-white rounded-xl border border-slate-200 px-5 py-3 shadow-xs flex flex-wrap items-center justify-between gap-3">
            <div class="text-xs text-slate-600 flex flex-wrap items-center gap-2">
                <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i>
                <span>Hasil TOPSIS siap: <strong>{{ count($ranked) }} PNS</strong> teranalisis pada unit ini.</span>
                <span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 font-mono font-bold text-[10px]">
                    Cut-Off: {{ \Carbon\Carbon::parse($cutOffDate ?? date('Y-m-d'))->format('d/m/Y') }}
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="toggleHasilSpk('hasilMode2Wrap', this)"
                    class="px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 rounded-xl text-xs font-bold transition inline-flex items-center gap-1.5">
                    <i data-lucide="eye-off" class="w-3.5 h-3.5"></i> <span>Sembunyikan Peta &amp; Ranking</span>
                </button>
                <form method="POST" action="{{ route('topsis.simpan-riwayat') }}" class="inline">
                    @csrf
                    <input type="hidden" name="mode" value="dinas_to_pns">
                    <input type="hidden" name="unit_id" value="{{ $selectedUnit->id }}">
                    <input type="hidden" name="tanggal_cutoff" value="{{ $cutOffDate ?? date('Y-m-d') }}">
                    <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold transition shadow-xs inline-flex items-center gap-1.5">
                        <i data-lucide="save" class="w-3.5 h-3.5"></i> Simpan ke Laporan (PDF / Excel)
                    </button>
                </form>
            </div>
        </div>

        <div id="hasilMode2Wrap" class="space-y-6">
        <!-- Peta Spasial Rekomendasi Dinas -> PNS -->
        <div id="mapSectionDinas" class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <i data-lucide="map" class="w-4 h-4 text-indigo-700"></i>
                    <h3 class="font-bold text-slate-900 text-sm">Peta Sebaran Domisili PNS — {{ $selectedUnit->nama_unit }}</h3>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-600">
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-indigo-700 inline-block"></span> Lokasi Kantor Dinas</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-3 rounded-full bg-emerald-600 inline-block"></span> Domisili PNS Unit Ini</span>
                    <label class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-rose-200 text-rose-700 font-semibold cursor-pointer hover:bg-rose-50 transition select-none">
                        <input type="checkbox" id="toggleHaversineMap2" onchange="syncHaversineLine2()" class="rounded border-rose-300 text-rose-600 focus:ring-rose-500 w-3.5 h-3.5">
                        <span>Garis Haversine</span>
                    </label>
                </div>
            </div>
            <div id="spkMapDinasToPns" style="height: 400px;" class="w-full relative z-0"></div>
        </div>

        <!-- Tabel Hasil Ranking Mode 2 -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                        <i data-lucide="award" class="w-4 h-4 text-amber-500"></i> Pemeringkatan Pegawai PNS pada {{ $selectedUnit->nama_unit }}
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Pegawai PNS pada unit ini diurutkan menggunakan 4 kriteria TOPSIS: Jarak (C1), Masa Jabatan (C2), Masa Kerja (C3), dan Wilayah (C4).
                    </p>
                </div>
                <div class="text-xs text-slate-500">
                    Total PNS Lolos Syarat: <strong>{{ count($ranked) }}</strong> Pegawai
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-slate-600 datatable-custom">
                    <thead class="bg-slate-50 text-slate-700 text-xs uppercase font-semibold border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3.5 text-center w-12 no-sort">Rank</th>
                            <th class="px-4 py-3.5">Pegawai PNS</th>
                            <th class="px-4 py-3.5">Jabatan &amp; Kelas</th>
                            <th class="px-4 py-3.5 text-right">C1: Jarak OSRM (km)</th>
                            <th class="px-4 py-3.5 text-right">Jarak Haversine</th>
                            <th class="px-4 py-3.5 text-center">C2: Masa Jabatan</th>
                            <th class="px-4 py-3.5 text-center">C3: Masa Kerja</th>
                            <th class="px-4 py-3.5 text-center">C4: Wilayah</th>
                            <th class="px-4 py-3.5 text-center font-mono font-bold text-indigo-900">Nilai V<sub>i</sub></th>
                            <th class="px-4 py-3.5 text-center no-sort">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($ranked as $item)
                            <tr class="table-row-standard group">
                                <td class="px-4 py-3.5 text-center font-bold">
                                    @if ($item['rank'] === 1)
                                        <span class="w-6 h-6 rounded-full bg-amber-500 text-white inline-flex items-center justify-center font-extrabold text-xs shadow-xs">1</span>
                                    @elseif ($item['rank'] === 2)
                                        <span class="w-6 h-6 rounded-full bg-slate-400 text-white inline-flex items-center justify-center font-bold text-xs">2</span>
                                    @elseif ($item['rank'] === 3)
                                        <span class="w-6 h-6 rounded-full bg-amber-700 text-white inline-flex items-center justify-center font-bold text-xs">3</span>
                                    @else
                                        <span class="text-xs text-slate-500 font-mono">{{ $item['rank'] }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-bold text-slate-900 group-hover:text-blue-700 transition">{{ $item['asn']->nama ?? 'Pegawai PNS' }}</div>
                                    <div class="text-xs text-slate-400 font-mono">NIP. {{ $item['asn']->nip ?? '-' }} &bull; Gol. {{ $item['asn']->pangkat_golongan ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="font-medium text-slate-800 text-xs">{{ $item['asn']->jabatan ?? '-' }}</div>
                                    <div class="flex flex-wrap items-center gap-1 mt-0.5">
                                        <span class="inline-block px-1.5 py-0.2 rounded text-[9px] font-bold uppercase {{ ($item['asn']->jenis_jabatan ?? '') === 'fungsional' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-slate-100 text-slate-700' }}">
                                            {{ $item['asn']->jenis_jabatan ?? 'Pelaksana' }}
                                        </span>
                                        @if ($item['asn']->masterJabatan?->kelas_jabatan)
                                            <span class="inline-block px-1.5 py-0.2 rounded text-[9px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                                Kls {{ $item['asn']->masterJabatan->kelas_jabatan }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap text-xs">
                                    <div class="font-bold text-indigo-800">{{ number_format($item['jarak_ke_dinas_km'], 2) }} km</div>
                                    @if (!empty($item['durasi_menit']))
                                        <div class="text-[10px] text-slate-500">~{{ $item['durasi_menit'] }} mnt (OSRM)</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right whitespace-nowrap text-xs">
                                    <div class="font-semibold text-slate-700">{{ number_format($item['haversine_km'] ?? 0, 2) }} km</div>
                                    <div class="text-[10px] text-slate-400">Garis Lurus</div>
                                </td>
                                <td class="px-4 py-3.5 text-center text-xs whitespace-nowrap">
                                    <div class="font-bold text-slate-800">{{ number_format($item['masa_jabatan_tahun'], 1) }} Thn</div>
                                    <span class="inline-block px-1.5 py-0.2 rounded text-[9px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">&ge; {{ $item['min_masa_jabatan_tahun'] ?? 2 }} Thn</span>
                                </td>
                                <td class="px-4 py-3.5 text-center text-xs whitespace-nowrap">
                                    <div class="font-bold text-slate-800">{{ number_format($item['masa_kerja_tahun'], 1) }} Thn</div>
                                    <span class="inline-block px-1.5 py-0.2 rounded text-[9px] font-bold {{ !empty($item['masa_kerja_keluar_ok']) ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                        {{ !empty($item['masa_kerja_keluar_ok']) ? 'Bisa Keluar (>'.$item['min_masa_kerja_keluar_tahun'].' Th)' : 'Dalam Daerah (<'.$item['min_masa_kerja_keluar_tahun'].' Th)' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-center text-xs">
                                    @php $we = $item['wilayah_eval'] ?? null; @endphp
                                    @if ($we)
                                        <span class="px-2 py-0.5 rounded-full font-bold border text-[10px] {{ $we['badge_class'] }}">{{ $we['label'] }} (Skor {{ (int)($we['skor'] ?? 0) }})</span>
                                        <div class="text-[10px] text-slate-400 mt-0.5">{{ $we['asn_kec'] }}, {{ $we['asn_kab'] }}</div>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-center font-mono font-bold text-xs text-indigo-900">{{ number_format($item['vi'], 4) }}</td>
                                <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                            onclick="focusPnsOnMap({{ $item['asn']->domisili_lat ?? 0 }}, {{ $item['asn']->domisili_lng ?? 0 }}, {{ json_encode($item['asn']->nama ?? 'Pegawai PNS') }}, {{ $item['rank'] }}, '{{ number_format($item['jarak_ke_dinas_km'], 2) }}', '{{ number_format($item['vi'], 4) }}')"
                                            class="px-2.5 py-1.5 bg-indigo-50 hover:bg-indigo-600 text-indigo-700 hover:text-white border border-indigo-200 hover:border-indigo-600 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1 shadow-2xs">
                                            <i data-lucide="map-pin" class="w-3.5 h-3.5"></i> Peta
                                        </button>
                                        <a href="{{ route('topsis.index', ['mode' => 'pns_to_dinas', 'asn_id' => $item['id']]) }}"
                                            class="px-2.5 py-1.5 bg-blue-50 hover:bg-blue-700 text-blue-700 hover:text-white border border-blue-200 hover:border-blue-700 rounded-lg text-xs font-semibold transition inline-flex items-center gap-1 shadow-2xs"
                                            title="Cari rekomendasi unit kerja tujuan untuk PNS ini (Model 2)">
                                            <i data-lucide="compass" class="w-3.5 h-3.5"></i> Cari Dinas
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tombol & Panel Rincian Perhitungan TOPSIS -->
        @include('topsis._perhitungan-topsis')
        </div>

        @elseif (request()->filled('unit_id'))
            <div class="p-8 text-center bg-white rounded-xl border border-slate-200 text-slate-400">
                <i data-lucide="info" class="w-8 h-8 text-slate-300 mx-auto mb-2"></i>
                Tidak ada PNS pada unit ini yang memenuhi syarat mutlak Masa Jabatan minimal.
            </div>
        @endif

    @endif

</div>
@endsection

@push('scripts')
<script>
    window.toggleHasilSpk = function (wrapId, btn) {
        const el = document.getElementById(wrapId);
        if (!el) return;
        const isHidden = el.classList.toggle('hidden');
        const span = btn ? btn.querySelector('span') : null;
        if (span) span.textContent = isHidden ? 'Tampilkan Peta & Ranking' : 'Sembunyikan Peta & Ranking';
        if (!isHidden) {
            if (typeof spkMap1 !== 'undefined' && spkMap1) setTimeout(() => spkMap1.invalidateSize(), 120);
            if (typeof spkMap2 !== 'undefined' && spkMap2) setTimeout(() => spkMap2.invalidateSize(), 120);
        }
    };
</script>
@endpush

@if ($activeMode === 'pns_to_dinas' && $selectedAsn && count($ranked) > 0)
@push('scripts')
<script>
    let spkMap1, activeHighlightLine1, activeHighlightMarker1, activeHaversineLine1, activeTarget1 = null;
    const pnsHomeLat = {{ $selectedAsn->domisili_lat ?? -6.32635 }};
    const pnsHomeLng = {{ $selectedAsn->domisili_lng ?? 108.32042 }};

    function calcHaversineKm(lat1, lng1, lat2, lng2) {
        const R = 6371.0;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLng = (lng2 - lng1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLng / 2) ** 2;
        return (2 * R * Math.asin(Math.sqrt(a))).toFixed(2);
    }

    window.syncHaversineLine1 = function () {
        if (!spkMap1) return;
        if (activeHaversineLine1) {
            spkMap1.removeLayer(activeHaversineLine1);
            activeHaversineLine1 = null;
        }
        const cb = document.getElementById('toggleHaversineMap1');
        if (!cb || !cb.checked || !activeTarget1) return;
        const havKm = calcHaversineKm(pnsHomeLat, pnsHomeLng, activeTarget1.lat, activeTarget1.lng);
        activeHaversineLine1 = L.polyline([[pnsHomeLat, pnsHomeLng], [activeTarget1.lat, activeTarget1.lng]], {
            color: '#e11d48', weight: 3, dashArray: '7, 7', opacity: 0.9
        }).addTo(spkMap1).bindTooltip(`Haversine (Garis Lurus): <strong>${havKm} km</strong>`, { sticky: true });
    };

    document.addEventListener('DOMContentLoaded', function () {
        if (!document.getElementById('spkMapPnsToDinas')) return;
        spkMap1 = L.map('spkMapPnsToDinas').setView([pnsHomeLat, pnsHomeLng], 12);
        window.attachGmapBasemap(spkMap1);

        const bounds = [[pnsHomeLat, pnsHomeLng]];
        L.marker([pnsHomeLat, pnsHomeLng], {
            icon: window.createGmapPinIcon({ color: '#ea4335', type: 'home', size: 'lg' })
        }).addTo(spkMap1).bindPopup(`<strong>Domisili PNS</strong><br/>{{ addslashes($selectedAsn->nama) }}`).openPopup();

        @if($selectedAsn->unitSaatIni && $selectedAsn->unitSaatIni->kantor_lat)
            const asalLat = {{ $selectedAsn->unitSaatIni->kantor_lat }};
            const asalLng = {{ $selectedAsn->unitSaatIni->kantor_lng }};
            L.marker([asalLat, asalLng], {
                icon: window.createGmapPinIcon({ color: '#64748b', type: 'office', size: 'md' })
            }).addTo(spkMap1).bindPopup(`<strong>Kantor Asal</strong><br/>{{ addslashes($selectedAsn->unitSaatIni->nama_unit) }}<br/>Jarak: {{ number_format($selectedAsn->jarak_ke_kantor_km, 2) }} km`);
            L.polyline([[pnsHomeLat, pnsHomeLng], [asalLat, asalLng]], { color: '#94a3b8', weight: 2, dashArray: '5, 6', opacity: 0.7 }).addTo(spkMap1);
            bounds.push([asalLat, asalLng]);
        @endif

        @php
            $topUnitsMap = collect($ranked)->take(10)->map(fn($item) => [
                'rank' => $item['rank'],
                'nama' => $item['unit']->nama_unit ?? 'Unit Kerja',
                'lat' => (float)($item['unit']->kantor_lat ?? 0),
                'lng' => (float)($item['unit']->kantor_lng ?? 0),
                'jarak' => number_format($item['jarak_baru_km'], 2),
                'vi' => number_format($item['vi'], 4),
            ])->values();
        @endphp
        const topUnits = @json($topUnitsMap);

        topUnits.forEach(u => {
            if (!u.lat || !u.lng) return;
            L.marker([u.lat, u.lng], {
                icon: window.createGmapPinIcon({ color: u.rank === 1 ? '#059669' : '#10b981', type: 'rank', label: '#' + u.rank, size: u.rank === 1 ? 'lg' : 'md' })
            }).addTo(spkMap1).bindPopup(`<span style="font-weight:700;color:#059669;">Rank #${u.rank}</span><br/><strong>${u.nama}</strong><br/>Jarak: <strong>${u.jarak} km</strong> &bull; V<sub>i</sub>: ${u.vi}`);
            if (u.rank <= 3) bounds.push([u.lat, u.lng]);
        });

        if (bounds.length > 1) spkMap1.fitBounds(bounds, { padding: [40, 40] });
        if (topUnits.length > 0 && topUnits[0].lat && topUnits[0].lng) {
            const first = topUnits[0];
            drawOsrmTrack1(first.lat, first.lng, first.nama, first.rank, first.jarak, first.vi, false);
        }
    });

    function focusUnitOnMap(lat, lng, nama, rank, jarak, vi) {
        if (!spkMap1 || !lat || !lng) return;
        document.getElementById('mapSection').scrollIntoView({ behavior: 'smooth', block: 'center' });
        drawOsrmTrack1(lat, lng, nama, rank, jarak, vi, true);
    }

    function drawOsrmTrack1(lat, lng, nama, rank, jarak, vi, openPop) {
        if (activeHighlightLine1) spkMap1.removeLayer(activeHighlightLine1);
        if (activeHighlightMarker1) spkMap1.removeLayer(activeHighlightMarker1);
        activeTarget1 = { lat, lng, nama };
        syncHaversineLine1();

        activeHighlightLine1 = L.polyline([[pnsHomeLat, pnsHomeLng], [lat, lng]], { color: '#2563eb', weight: 3, dashArray: '6, 6', opacity: 0.75 }).addTo(spkMap1);
        activeHighlightMarker1 = L.marker([lat, lng], {
            icon: window.createGmapPinIcon({ color: '#1d4ed8', type: 'rank', label: '#' + rank, size: 'lg' })
        }).addTo(spkMap1).bindPopup(`<span style="font-weight:700;color:#1d4ed8;">Rank #${rank}</span><br/><strong>${nama}</strong><br/>Jarak: <strong>${jarak} km</strong> &bull; V<sub>i</sub>: ${vi}`);

        if (openPop) {
            activeHighlightMarker1.openPopup();
            spkMap1.fitBounds([[pnsHomeLat, pnsHomeLng], [lat, lng]], { padding: [60, 60] });
        }

        fetch(`https://router.project-osrm.org/route/v1/driving/${pnsHomeLng},${pnsHomeLat};${lng},${lat}?overview=full&geometries=geojson`)
            .then(r => r.json())
            .then(data => {
                if (data.code === 'Ok' && data.routes && data.routes.length > 0) {
                    const route = data.routes[0];
                    const km = (route.distance / 1000).toFixed(2);
                    const menit = Math.round(route.duration / 60);
                    const coords = route.geometry.coordinates.map(c => [c[1], c[0]]);
                    if (activeHighlightLine1) spkMap1.removeLayer(activeHighlightLine1);
                    activeHighlightLine1 = L.polyline(coords, { color: '#2563eb', weight: 4.5, opacity: 0.9 }).addTo(spkMap1);
                    activeHighlightMarker1.setPopupContent(`<span style="font-weight:700;color:#1d4ed8;">Rank #${rank}</span><br/><strong>${nama}</strong><br/>Rute Jalan (OSRM): <strong>${km} km</strong> (~${menit} mnt)<br/>V<sub>i</sub>: <strong>${vi}</strong>`);
                    if (openPop) {
                        activeHighlightMarker1.openPopup();
                        spkMap1.fitBounds(activeHighlightLine1.getBounds(), { padding: [50, 50] });
                    }
                }
            }).catch(() => {});
    }
</script>
@endpush
@elseif ($activeMode === 'dinas_to_pns' && $selectedUnit && count($ranked) > 0)
@push('scripts')
<script>
    let spkMap2, activeHighlightLine2, activeHighlightMarker2, activeHaversineLine2, activeTarget2 = null;
    const dinasLat = {{ $selectedUnit->kantor_lat ?? -6.32635 }};
    const dinasLng = {{ $selectedUnit->kantor_lng ?? 108.32042 }};

    function calcHaversineKm2(lat1, lng1, lat2, lng2) {
        const R = 6371.0;
        const dLat = (lat2 - lat1) * Math.PI / 180;
        const dLng = (lng2 - lng1) * Math.PI / 180;
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(lat1 * Math.PI / 180) * Math.cos(lat2 * Math.PI / 180) * Math.sin(dLng / 2) ** 2;
        return (2 * R * Math.asin(Math.sqrt(a))).toFixed(2);
    }

    window.syncHaversineLine2 = function () {
        if (!spkMap2) return;
        if (activeHaversineLine2) {
            spkMap2.removeLayer(activeHaversineLine2);
            activeHaversineLine2 = null;
        }
        const cb = document.getElementById('toggleHaversineMap2');
        if (!cb || !cb.checked || !activeTarget2) return;
        const havKm = calcHaversineKm2(activeTarget2.lat, activeTarget2.lng, dinasLat, dinasLng);
        activeHaversineLine2 = L.polyline([[activeTarget2.lat, activeTarget2.lng], [dinasLat, dinasLng]], {
            color: '#e11d48', weight: 3, dashArray: '7, 7', opacity: 0.9
        }).addTo(spkMap2).bindTooltip(`Haversine (Garis Lurus): <strong>${havKm} km</strong>`, { sticky: true });
    };

    document.addEventListener('DOMContentLoaded', function () {
        if (!document.getElementById('spkMapDinasToPns')) return;
        spkMap2 = L.map('spkMapDinasToPns').setView([dinasLat, dinasLng], 12);
        window.attachGmapBasemap(spkMap2);

        const bounds = [[dinasLat, dinasLng]];
        L.marker([dinasLat, dinasLng], {
            icon: window.createGmapPinIcon({ color: '#1d4ed8', type: 'office', size: 'lg' })
        }).addTo(spkMap2).bindPopup(`<strong>Lokasi Kantor Dinas</strong><br/>{{ addslashes($selectedUnit->nama_unit) }}`).openPopup();

        @php
            $topPnsMap = collect($ranked)->take(10)->map(fn($item) => [
                'rank' => $item['rank'],
                'nama' => $item['asn']->nama ?? 'Pegawai PNS',
                'lat' => (float)($item['asn']->domisili_lat ?? 0),
                'lng' => (float)($item['asn']->domisili_lng ?? 0),
                'jarak' => number_format($item['jarak_ke_dinas_km'], 2),
                'vi' => number_format($item['vi'], 4),
            ])->values();
        @endphp
        const topPns = @json($topPnsMap);

        topPns.forEach(p => {
            if (!p.lat || !p.lng) return;
            L.marker([p.lat, p.lng], {
                icon: window.createGmapPinIcon({ color: p.rank === 1 ? '#059669' : '#10b981', type: 'rank', label: '#' + p.rank, size: p.rank === 1 ? 'lg' : 'md' })
            }).addTo(spkMap2).bindPopup(`<span style="font-weight:700;color:#059669;">Rank #${p.rank}</span><br/><strong>${p.nama}</strong><br/>Jarak ke Dinas: <strong>${p.jarak} km</strong> &bull; V<sub>i</sub>: ${p.vi}`);
            if (p.rank <= 3) bounds.push([p.lat, p.lng]);
        });

        if (bounds.length > 1) spkMap2.fitBounds(bounds, { padding: [40, 40] });
        if (topPns.length > 0 && topPns[0].lat && topPns[0].lng) {
            const first = topPns[0];
            drawOsrmTrack2(first.lat, first.lng, first.nama, first.rank, first.jarak, first.vi, false);
        }
    });

    function focusPnsOnMap(lat, lng, nama, rank, jarak, vi) {
        if (!spkMap2 || !lat || !lng) return;
        document.getElementById('mapSectionDinas').scrollIntoView({ behavior: 'smooth', block: 'center' });
        drawOsrmTrack2(lat, lng, nama, rank, jarak, vi, true);
    }

    function drawOsrmTrack2(lat, lng, nama, rank, jarak, vi, openPop) {
        if (activeHighlightLine2) spkMap2.removeLayer(activeHighlightLine2);
        if (activeHighlightMarker2) spkMap2.removeLayer(activeHighlightMarker2);
        activeTarget2 = { lat, lng, nama };
        syncHaversineLine2();

        activeHighlightLine2 = L.polyline([[dinasLat, dinasLng], [lat, lng]], { color: '#4338ca', weight: 3, dashArray: '6, 6', opacity: 0.75 }).addTo(spkMap2);
        activeHighlightMarker2 = L.marker([lat, lng], {
            icon: window.createGmapPinIcon({ color: '#ea4335', type: 'rank', label: '#' + rank, size: 'lg' })
        }).addTo(spkMap2).bindPopup(`<span style="font-weight:700;color:#4338ca;">Rank #${rank}</span><br/><strong>${nama}</strong><br/>Jarak: <strong>${jarak} km</strong> &bull; V<sub>i</sub>: ${vi}`);

        if (openPop) {
            activeHighlightMarker2.openPopup();
            spkMap2.fitBounds([[dinasLat, dinasLng], [lat, lng]], { padding: [60, 60] });
        }

        fetch(`https://router.project-osrm.org/route/v1/driving/${lng},${lat};${dinasLng},${dinasLat}?overview=full&geometries=geojson`)
            .then(r => r.json())
            .then(data => {
                if (data.code === 'Ok' && data.routes && data.routes.length > 0) {
                    const route = data.routes[0];
                    const km = (route.distance / 1000).toFixed(2);
                    const menit = Math.round(route.duration / 60);
                    const coords = route.geometry.coordinates.map(c => [c[1], c[0]]);
                    if (activeHighlightLine2) spkMap2.removeLayer(activeHighlightLine2);
                    activeHighlightLine2 = L.polyline(coords, { color: '#4338ca', weight: 4.5, opacity: 0.9 }).addTo(spkMap2);
                    activeHighlightMarker2.setPopupContent(`<span style="font-weight:700;color:#4338ca;">Rank #${rank}</span><br/><strong>${nama}</strong><br/>Rute Jalan (OSRM): <strong>${km} km</strong> (~${menit} mnt)<br/>V<sub>i</sub>: <strong>${vi}</strong>`);
                    if (openPop) {
                        activeHighlightMarker2.openPopup();
                        spkMap2.fitBounds(activeHighlightLine2.getBounds(), { padding: [50, 50] });
                    }
                }
            }).catch(() => {});
    }
</script>
@endpush
@endif
