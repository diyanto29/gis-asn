# Laporan Audit & Perbaikan Perhitungan SPK TOPSIS (Acuan Excel vs Sistem SIMUTASI-GIS)

**Tanggal Audit:** 10 Desember 2026  
**File Acuan 1 (Mode 1 — PNS ➔ Unit Kerja):** `TOPSIS_Rekomendasi_PNS_Mencari_unit_Kerja_revisi.xlsx`  
**File Acuan 2 (Mode 2 — Dinas ➔ PNS):** `TOPSIS_Rekomendasi_PNS_BKPSDM_XYZ.xlsx`

---

## 1. Ringkasan 6 Bug / Perbedaan yang Ditemukan & Perbaikannya

| No | Modul / Mode | Temuan Bug Sebelum Perbaikan | Acuan Excel (Benar) | Perbaikan yang Diterapkan | Status |
|:---:|:---|:---|:---|:---|:---:|
| **1** | **Mode 2 (`dinas_to_pns`) — Atribut C1** | `C1 (Jarak)` bertipe **`cost`**, sehingga ranking terbalik total (PNS terdekat jadi Rank #1, PNS terjauh `44,07 km` jadi Rank #10). | `C1 (Jarak)` bertipe **`Benefit`** (*semakin jauh semakin diprioritaskan keluar*; `Ivan Rizky 44,07 km` = **Rank #1**). | Diubah ke **`benefit`** melalui migrasi `2026_12_10_071420_sync_topsis_criteria_with_excel_reference.php`. | **Fixed** |
| **2** | **Mode 2 (`dinas_to_pns`) — Bobot Kriteria** | Bobot default DB masih `0,35 / 0,25 / 0,20 / 0,20`. | Bobot acuan Excel: `0,35 / 0,20 / 0,15 / 0,30` (Total `1,00`). | Diselaraskan di migrasi `sync_topsis_criteria_with_excel_reference.php`. | **Fixed** |
| **3** | **Mode 2 (`dinas_to_pns`) — Filter Masa Jabatan** | PNS dengan masa jabatan `< 2 tahun` di-`continue` (digugurkan), sehingga 6 dari 10 PNS BKPSDM tidak masuk matriks. | Seluruh 10 PNS BKPSDM masuk matriks (termasuk `Ulfah 1,08 thn` = Rank #3 & `Renne 0,33 thn` = Rank #4). | Dihapus `continue;` pada `TopsisController::buildDinasToPnsData()` sehingga seluruh PNS unit masuk pemeringkatan. | **Fixed** |
| **4** | **Mode 1 (`pns_to_dinas`) — Struktur 4 Kriteria** | Sistem lama memakai Masa Jabatan, Masa Kerja, & Unit Asal (konstan untuk 1 PNS) — tidak sesuai kriteria Excel Revisi. | 4 kriteria spesifik unit tujuan: **C1 Jarak** (`Cost`, `0,35`), **C2 Formasi Jabatan** (`Benefit`, `0,20`: `<=1→1`, `2–3→2`, `>3→3`), **C3 Kebutuhan Pegawai Unit Tujuan** (`Cost`, `0,20`: `<=50%→1`, `<=75%→2`, `>75%→3`), **C4 Wilayah** (`Benefit`, `0,25`: Beda Kec `1`, Sama Kec Beda Desa `2`, Sama Kec & Desa `3`). | Ditambahkan `evaluasiKebutuhanUnitTujuan()` & `evaluasiKesesuaianWilayah()` di `MutasiRuleService.php`, diperbarui di `TopsisController`, `SimulasiMandiriController`, dan migrasi DB. | **Fixed** |
| **5** | **Mode 1 (`pns_to_dinas`) — Default Radius 10 km** | Default `radius=10` memotong 4 dari 5 unit tujuan yang memiliki formasi cocok pada kasus `Adi Riyanto`. | Menampilkan seluruh 5 unit kerja yang memiliki formasi cocok (`3,78 km` s.d. `55,58 km`). | Default `$radiusParam` diubah menjadi `'all'` di `TopsisController::buildPnsToDinasData()`. | **Fixed** |
| **6** | **Engine `TopsisService` & Template Laporan PDF/Excel** | `TopsisService` membulatkan matriks `R` dan `Y` ke 6 desimal di tengah jalan; header/kolom laporan PDF & Excel Mode 1 masih memakai kriteria lama. | Perhitungan `Y`, `A+`, `A-`, `D+`, `D-`, `V` memakai presisi float penuh; kolom laporan Mode 1 menampilkan `C1 Jarak`, `C2 Formasi`, `C3 Kebutuhan Pegawai`, `C4 Wilayah`. | `TopsisService.php` diubah memakai `$rawMatrixY` presisi penuh; `laporan-pdf.blade.php`, `laporan-excel.blade.php`, dan `topsis/index.blade.php` diselaraskan 100%. | **Fixed** |

---

## 2. Bukti Hasil Uji Verifikasi Otomatis (Sistem PHP vs Excel Acuan)

### A. Mode 1 — PNS ➔ Unit Kerja (`Adi Riyanto`, 5 Unit Kerja Kandidat)

| Rank | Unit Kerja Tujuan | D+ (Sistem) | D- (Sistem) | Vi (Sistem) | Vi (Excel) | Selisih |
|:---:|:---|---:|---:|---:|---:|:---:|
| **1** | SD NEGERI KAPLONGAN 2 | `0,0806` | `0,2889` | **`0,7819`** | `0,7819` | `0,0000` |
| **2** | SMP NEGERI 2 SLIYEG | `0,1289` | `0,2269` | **`0,6377`** | `0,6377` | `0,0000` |
| **3** | SMP NEGERI 2 TUKDANA | `0,1324` | `0,1940` | **`0,5943`** | `0,5943` | `0,0000` |
| **4** | SD NEGERI CIDEMPET 2 | `0,1392` | `0,1859` | **`0,5718`** | `0,5718` | `0,0000` |
| **5** | SMP NEGERI 1 ANJATAN | `0,2999` | `0,0000` | **`0,0000`** | `0,0000` | `0,0000` |

### B. Mode 2 — Dinas ➔ PNS (`BKPSDM`, 10 PNS, Tanggal Acuan `2026-12-09`)

| Rank | Alternatif PNS | D+ (Sistem) | D- (Sistem) | Vi (Sistem) | Vi (Excel) | Selisih |
|:---:|:---|---:|---:|---:|---:|:---:|
| **1** | PNS2 — IVAN RIZKY PRATAMA | `0,0716` | `0,2393` | **`0,7697`** | `0,7697` | `0,0000` |
| **2** | PNS1 — RIZALLUDIN | `0,0986` | `0,1753` | **`0,6400`** | `0,6400` | `0,0000` |
| **3** | PNS10 — ULFAH MEIDYA RACHMAWATI | `0,1195` | `0,1602` | **`0,5727`** | `0,5727` | `0,0000` |
| **4** | PNS8 — RENNE AYNU QOLBY | `0,1650` | `0,1230` | **`0,4269`** | `0,4269` | `0,0000` |
| **5** | PNS6 — KALIL | `0,1878` | `0,1316` | **`0,4121`** | `0,4121` | `0,0000` |
| **6** | PNS5 — SRI TITIN FUJIATIN | `0,2206` | `0,1266` | **`0,3646`** | `0,3646` | `0,0000` |
| **7** | PNS7 — KASARI | `0,2458` | `0,0660` | **`0,2117`** | `0,2117` | `0,0000` |
| **8** | PNS4 — HABIBAH AR | `0,2537` | `0,0439` | **`0,1475`** | `0,1475` | `0,0000` |
| **9** | PNS9 — TATY HANDARINIH | `0,2461` | `0,0425` | **`0,1472`** | `0,1472` | `0,0000` |
| **10** | PNS3 — DIDIET PURWADI DARSONO | `0,2497` | `0,0261` | **`0,0947`** | `0,0947` | `0,0000` |

---

## 3. Catatan Data Operasional
- Agar kriteria **C4 (Wilayah)** pada Mode 1 memberikan skor akurat (`2` untuk Kecamatan sama / `3` untuk Kecamatan & Desa sama), pastikan kolom **`kecamatan`** dan **`kelurahan_desa`** pada **Master Unit Kerja** sudah diisi melalui form *Edit Unit Kerja* (Wilayah.id) yang sudah diperbaiki di commit `03e7deb`.
