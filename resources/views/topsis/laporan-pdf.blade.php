<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Hasil SPK TOPSIS — {{ $record->target_label }}</title>
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        body { font-family: Arial, Helvetica, sans-serif; color: #0f172a; font-size: 11px; margin: 0; padding: 20px; background: #f8fafc; }
        .sheet { max-width: 1100px; margin: 0 auto; background: #ffffff; padding: 24px 28px; border: 1px solid #e2e8f0; border-radius: 10px; }
        .kop { border-bottom: 3px double #0f172a; padding-bottom: 10px; margin-bottom: 16px; text-align: center; }
        .kop h1 { font-size: 15px; margin: 0; text-transform: uppercase; letter-spacing: 0.5px; }
        .kop h2 { font-size: 13px; margin: 2px 0; text-transform: uppercase; }
        .kop p { font-size: 10px; margin: 2px 0 0; color: #475569; }
        .meta { display: flex; justify-content: space-between; gap: 16px; margin-bottom: 14px; background: #f8fafc; border: 1px solid #e2e8f0; padding: 10px 14px; border-radius: 6px; }
        .meta div { line-height: 1.5; }
        h3 { font-size: 12px; margin: 14px 0 6px; color: #1e3a8a; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f1f5f9; font-weight: 700; font-size: 10px; text-transform: uppercase; color: #1e293b; }
        .num { text-align: right; font-family: monospace; }
        .center { text-align: center; }
        .rank1 { background: #ecfdf5; font-weight: 700; }
        .ttd { margin-top: 24px; display: flex; justify-content: flex-end; }
        .ttd-box { text-align: center; width: 240px; }
        .ttd-space { height: 56px; }
        .toolbar { max-width: 1100px; margin: 0 auto 12px; display: flex; justify-content: flex-end; gap: 8px; }
        .btn { padding: 8px 14px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: none; }
        .btn-primary { background: #1d4ed8; color: #ffffff; border-color: #1d4ed8; }
        .btn-green { background: #059669; color: #ffffff; border-color: #059669; }
        .btn-light { background: #ffffff; color: #334155; }
        @media print {
            body { background: #ffffff; padding: 0; }
            .sheet { border: none; padding: 0; max-width: none; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    @php $isMode1 = ($record->mode === 'pns_to_dinas'); @endphp

    <div class="toolbar no-print">
        <a href="{{ route('topsis.laporan.excel', $record->id) }}" class="btn btn-green">Download Excel (.xls)</a>
        <button type="button" onclick="window.print()" class="btn btn-primary">Cetak / Simpan sebagai PDF</button>
        <button type="button" onclick="window.close()" class="btn btn-light">Tutup</button>
    </div>

    <div class="sheet">
        <div class="kop">
            <h1>Pemerintah Kabupaten XYZ</h1>
            <h2>Badan Kepegawaian dan Pengembangan Sumber Daya Manusia (BKPSDM)</h2>
            <p>Laporan Hasil Pemeringkatan Sistem Pendukung Keputusan (SPK) Mutasi ASN — Metode TOPSIS &amp; GIS</p>
        </div>

        <div class="meta">
            <div>
                <strong>Mode Analisis:</strong> {{ $isMode1 ? 'Model 2 : PNS Cari Unit Kerja (4 Kriteria)' : 'Model 1 : Unit Kerja Cari PNS (4 Kriteria)' }}<br>
                <strong>Target Analisis:</strong> {{ $record->target_label }}<br>
                <strong>Keterangan Target:</strong> {{ $record->target_sublabel ?? '-' }}
            </div>
            <div>
                <strong>Tanggal Rekam:</strong> {{ $record->created_at->format('d/m/Y H:i') }} WIB<br>
                <strong>Cakupan / Filter:</strong> {{ $record->radius_label ?? '-' }} ({{ $record->total_alternatif }} Alternatif)<br>
                <strong>Operator:</strong> {{ $record->user->name ?? 'Administrator BKPSDM' }}
            </div>
        </div>

        <h3>1. Bobot &amp; Atribut Kriteria TOPSIS</h3>
        <table>
            <thead>
                <tr>
                    <th class="center" style="width: 60px;">Kode</th>
                    <th>Nama Kriteria</th>
                    <th class="center" style="width: 90px;">Atribut</th>
                    <th class="num" style="width: 100px;">Bobot</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($record->kriteria_snapshot ?? [] as $k)
                    <tr>
                        <td class="center"><strong>{{ $k['kode'] ?? '-' }}</strong></td>
                        <td>{{ $k['nama'] ?? '-' }}</td>
                        <td class="center">{{ strtoupper($k['atribut'] ?? '-') }}</td>
                        <td class="num">{{ round(((float)($k['bobot'] ?? 0)) * 100) }}% ({{ number_format((float)($k['bobot'] ?? 0), 2) }})</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <h3>2. Hasil Pemeringkatan Preferensi TOPSIS (V<sub>i</sub>)</h3>
        <table>
            <thead>
                <tr>
                    <th class="center" style="width: 45px;">Rank</th>
                    <th>{{ $isMode1 ? 'Unit Kerja Tujuan' : 'Pegawai PNS' }}</th>
                    <th>{{ $isMode1 ? 'Kategori' : 'Jabatan' }}</th>
                    <th class="num">C1: Jarak (Km)</th>
                    @if ($isMode1)
                        <th>C2: Formasi Jabatan</th>
                        <th>C3: Kebutuhan Pegawai</th>
                        <th>C4: Wilayah</th>
                    @else
                        <th class="num">C2: Masa Jabatan</th>
                        <th class="num">C3: Masa Kerja</th>
                        <th>C4: Wilayah</th>
                    @endif
                    <th class="num">D<sup>+</sup></th>
                    <th class="num">D<sup>&minus;</sup></th>
                    <th class="num">Nilai V<sub>i</sub></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($record->hasil_ranking ?? [] as $row)
                    <tr class="{{ ($row['rank'] ?? 0) == 1 ? 'rank1' : '' }}">
                        <td class="center">#{{ $row['rank'] ?? '-' }}</td>
                        <td>{{ $row['alternatif'] ?? '-' }}</td>
                        <td>{{ $row['sub_info'] ?? '-' }}</td>
                        <td class="num">{{ number_format((float)($row['c1_jarak'] ?? 0), 2) }}</td>
                        @if ($isMode1)
                            <td>{{ $row['c2_formasi'] ?? ($row['c4_formasi'] ?? '-') }}</td>
                            <td>{{ $row['c3_kebutuhan_unit'] ?? ($row['c5_unit_asal'] ?? '-') }}</td>
                            <td>{{ $row['c4_wilayah'] ?? '-' }}</td>
                        @else
                            <td class="num">{{ number_format((float)($row['c2_masa_jabatan'] ?? 0), 2) }} Th</td>
                            <td class="num">{{ number_format((float)($row['c3_masa_kerja'] ?? 0), 2) }} Th</td>
                            <td>{{ $row['c4_wilayah'] ?? ($row['c4_unit_asal'] ?? '-') }}</td>
                        @endif
                        <td class="num">{{ number_format((float)($row['d_positive'] ?? 0), 4) }}</td>
                        <td class="num">{{ number_format((float)($row['d_negative'] ?? 0), 4) }}</td>
                        <td class="num"><strong>{{ number_format((float)($row['vi'] ?? 0), 4) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="ttd">
            <div class="ttd-box">
                <div>Kabupaten XYZ, {{ $record->created_at->format('d/m/Y') }}</div>
                <div>Mengetahui,</div>
                <div><strong>Tim Penilai Kinerja / BKPSDM</strong></div>
                <div class="ttd-space"></div>
                <div><strong>____________________________</strong></div>
            </div>
        </div>
    </div>
</body>
</html>
