<?php echo "\xEF\xBB\xBF"; ?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta charset="UTF-8">
    <style>
        table { border-collapse: collapse; font-family: Arial, sans-serif; font-size: 11px; }
        th, td { border: 1px solid #334155; padding: 5px 8px; }
        th { background-color: #1e3a8a; color: #ffffff; font-weight: bold; }
        .title { font-size: 14px; font-weight: bold; border: none; }
        .meta { border: none; }
    </style>
</head>
<body>
    <table>
        <tr><td colspan="10" class="title">LAPORAN HASIL PERHITUNGAN SPK TOPSIS — BKPSDM KABUPATEN XYZ</td></tr>
        <tr><td colspan="10" class="meta">Mode: {{ $isMode1 ? 'Model 2 : PNS Cari Unit Kerja (4 Kriteria)' : 'Model 1 : Unit Kerja Cari PNS (4 Kriteria)' }}</td></tr>
        <tr><td colspan="10" class="meta">Target: {{ $record->target_label }} ({{ $record->target_sublabel ?? '-' }})</td></tr>
        <tr><td colspan="10" class="meta">Tanggal Rekam: {{ $record->created_at->format('d/m/Y H:i') }} WIB | Cakupan: {{ $record->radius_label ?? '-' }}</td></tr>
        <tr><td colspan="10" class="meta"></td></tr>
        <tr>
            <th>Rank</th>
            <th>{{ $isMode1 ? 'Unit Kerja Tujuan' : 'Pegawai PNS' }}</th>
            <th>{{ $isMode1 ? 'Kategori' : 'Jabatan' }}</th>
            <th>C1: Jarak (Km)</th>
            @if ($isMode1)
                <th>C2: Formasi Jabatan</th>
                <th>C3: Kebutuhan Pegawai</th>
                <th>C4: Wilayah</th>
            @else
                <th>C2: Masa Jabatan (Thn)</th>
                <th>C3: Masa Kerja (Thn)</th>
                <th>C4: Wilayah</th>
            @endif
            <th>D+</th>
            <th>D-</th>
            <th>Nilai Preferensi (Vi)</th>
        </tr>
        @foreach ($record->hasil_ranking ?? [] as $row)
            <tr>
                <td style="text-align:center;">{{ $row['rank'] ?? '-' }}</td>
                <td>{{ $row['alternatif'] ?? '-' }}</td>
                <td>{{ $row['sub_info'] ?? '-' }}</td>
                <td style="text-align:right;">{{ number_format((float)($row['c1_jarak'] ?? 0), 2, '.', '') }}</td>
                @if ($isMode1)
                    <td>{{ $row['c2_formasi'] ?? ($row['c4_formasi'] ?? '-') }}</td>
                    <td>{{ $row['c3_kebutuhan_unit'] ?? ($row['c5_unit_asal'] ?? '-') }}</td>
                    <td>{{ $row['c4_wilayah'] ?? '-' }}</td>
                @else
                    <td style="text-align:right;">{{ number_format((float)($row['c2_masa_jabatan'] ?? 0), 2, '.', '') }}</td>
                    <td style="text-align:right;">{{ number_format((float)($row['c3_masa_kerja'] ?? 0), 2, '.', '') }}</td>
                    <td>{{ $row['c4_wilayah'] ?? ($row['c4_unit_asal'] ?? '-') }}</td>
                @endif
                <td style="text-align:right;">{{ number_format((float)($row['d_positive'] ?? 0), 6, '.', '') }}</td>
                <td style="text-align:right;">{{ number_format((float)($row['d_negative'] ?? 0), 6, '.', '') }}</td>
                <td style="text-align:right; font-weight:bold;">{{ number_format((float)($row['vi'] ?? 0), 6, '.', '') }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
