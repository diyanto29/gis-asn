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
        <tr><td colspan="{{ $isMode1 ? 11 : 10 }}" class="title">LAPORAN HASIL PERHITUNGAN SPK TOPSIS — BKPSDM KABUPATEN XYZ</td></tr>
        <tr><td colspan="{{ $isMode1 ? 11 : 10 }}" class="meta">Mode: {{ $isMode1 ? 'Mode 1 (PNS ke Dinas - 5 Kriteria)' : 'Mode 2 (Dinas ke PNS - 4 Kriteria)' }}</td></tr>
        <tr><td colspan="{{ $isMode1 ? 11 : 10 }}" class="meta">Target: {{ $record->target_label }} ({{ $record->target_sublabel ?? '-' }})</td></tr>
        <tr><td colspan="{{ $isMode1 ? 11 : 10 }}" class="meta">Tanggal Rekam: {{ $record->created_at->format('d/m/Y H:i') }} WIB | Cakupan: {{ $record->radius_label ?? '-' }}</td></tr>
        <tr><td colspan="{{ $isMode1 ? 11 : 10 }}" class="meta"></td></tr>
        <tr>
            <th>Rank</th>
            <th>{{ $isMode1 ? 'Unit Kerja Tujuan' : 'Pegawai PNS' }}</th>
            <th>{{ $isMode1 ? 'Kategori' : 'Jabatan' }}</th>
            <th>C1: Jarak (Km)</th>
            <th>C2: Masa Jabatan (Thn)</th>
            <th>C3: Masa Kerja (Thn)</th>
            @if ($isMode1)
                <th>C4: Kebutuhan Unit Saat Ini</th>
                <th>Keterangan</th>
            @else
                <th>C4: Kebutuhan Unit Saat Ini</th>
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
                <td style="text-align:right;">{{ number_format((float)($row['c2_masa_jabatan'] ?? 0), 1, '.', '') }}</td>
                <td style="text-align:right;">{{ number_format((float)($row['c3_masa_kerja'] ?? 0), 1, '.', '') }}</td>
                @if ($isMode1)
                    <td>{{ $row['c5_unit_asal'] ?? $row['c4_unit_asal'] ?? '-' }}</td>
                    <td>{{ $row['c4_formasi'] ?? '-' }}</td>
                @else
                    <td>{{ $row['c4_unit_asal'] ?? '-' }}</td>
                @endif
                <td style="text-align:right;">{{ number_format((float)($row['d_positive'] ?? 0), 6, '.', '') }}</td>
                <td style="text-align:right;">{{ number_format((float)($row['d_negative'] ?? 0), 6, '.', '') }}</td>
                <td style="text-align:right; font-weight:bold;">{{ number_format((float)($row['vi'] ?? 0), 6, '.', '') }}</td>
            </tr>
        @endforeach
    </table>
</body>
</html>
