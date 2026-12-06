# Dokumen Pendukung Skripsi — SIMUTASI-GIS
> **Sistem Pendukung Keputusan Pemetaan Spasial & Rekomendasi Mutasi ASN (BKPSDM)**
> Berbasis **GIS (Google Maps / Leaflet + OSRM + Wilayah.id)** dan **Metode TOPSIS (Multi-Criteria Decision Making)**

Dokumen ini disusun sebagai bahan referensi siap pakai untuk **Bab 3 (Metodologi & Perancangan Sistem)** dan **Bab 4 (Implementasi & Pengujian)** skripsi. Seluruh entitas, atribut, relasi, dan alur kerja telah diselaraskan 100% dengan basis data dan kode program aktual pada repositori `simutasi-asn`.

---

## Daftar Isi
1. [Arsitektur Sistem](#1-arsitektur-sistem)
2. [Use Case Diagram & Skenario](#2-use-case-diagram--skenario)
3. [Physical ERD (Skema Relasi Database) & Kamus Data](#3-physical-erd-skema-relasi-database--kamus-data)
4. [Class Diagram (Model, Service, Controller)](#4-class-diagram-model-service-controller)
5. [Activity Diagrams (3 Alur Bisnis Utama)](#5-activity-diagrams-3-alur-bisnis-utama)
6. [Sequence Diagrams (2 Alur Interaksi Utama)](#6-sequence-diagrams-2-alur-interaksi-utama)
7. [Flowchart Algoritma TOPSIS & Aturan Mutasi](#7-flowchart-algoritma-topsis--aturan-mutasi)
8. [Tabel Pengujian Black-Box (Bab 4)](#8-tabel-pengujian-black-box-bab-4)

---

## 1. Arsitektur Sistem

```mermaid
flowchart LR
    subgraph Client["Client Layer (Browser Web - Light Theme GovTech)"]
        A1["Admin BKPSDM / Baperjakat"]
        A2["Pegawai PNS (Portal Mandiri)"]
    end

    subgraph App["Application Layer (Laravel 11+ / PHP 8.3+)"]
        MW["Auth & RBAC Middleware (role:admin / role:asn)"]
        CTRL["Thin Controllers (Topsis, Asn, VerifikasiLokasi, Formasi, Kriteria, Wilayah)"]
        SVC["Service Layer: TopsisService, MutasiRuleService, HaversineService"]
    end

    subgraph Data["Data & External Services"]
        DB[("MariaDB / MySQL (11 Tabel Utama)")]
        FS[("Private Storage (Bukti KTP & mutasi_rules.json)")]
        EXT1["Wilayah.id / Emsifa API (4 Tingkat Administratif)"]
        EXT2["OSRM Driving Engine & Google Maps / OSM Tiles"]
    end

    A1 --> MW
    A2 --> MW
    MW --> CTRL
    CTRL --> SVC
    SVC --> DB
    CTRL --> DB
    CTRL --> FS
    CTRL --> EXT1
    Client --> EXT2
```

---

## 2. Use Case Diagram & Skenario

### 2.1 Diagram Use Case

> **File Gambar Use Case Siap Insert ke MS Word:**
> - Versi PNG Resolusi Tinggi: [`docs/diagrams/use_case_simutasi_gis.png`](./diagrams/use_case_simutasi_gis.png)
> - Versi Vektor SVG (Tajam saat Diperbesar): [`docs/diagrams/use_case_simutasi_gis.svg`](./diagrams/use_case_simutasi_gis.svg)

```mermaid
flowchart LR
    Admin(["Admin BKPSDM"])
    PNS(["Pegawai PNS"])

    subgraph Sistem["SIMUTASI-GIS (Sistem Pemetaan & Rekomendasi Mutasi ASN)"]
        UC1["Login / Logout (RBAC)"]
        UC2["Dashboard Peta Sebaran GIS"]
        UC3["Kelola Data PNS, Unit Kerja, Master Jabatan, Formasi & User"]
        UC4["Atur Kriteria, Bobot & Subkriteria Dinamis (C1-C5)"]
        UC5["Jalankan SPK TOPSIS Mode 1 (PNS ke Dinas - 5 Kriteria)"]
        UC6["Jalankan SPK TOPSIS Mode 2 (Dinas ke PNS - 4 Kriteria)"]
        UC7["Lihat Rincian 6 Tahap TOPSIS (X, R, Y, A+/A-, D+/D-, Vi)"]
        UC8["Simpan Riwayat TOPSIS & Export Laporan (PDF / Excel)"]
        UC9["Verifikasi & Approval Perubahan Pin Lokasi + Bukti KTP"]
        UC10["Lihat Profil Read-Only & Ajukan Perubahan Pin + Upload KTP"]
        UC11["Lihat Riwayat Pergantian Pin Titik Lokasi"]
        UC12["Lihat Peta Rute OSRM & Rekomendasi Unit Kerja (Portal PNS)"]
    end

    Admin --> UC1
    Admin --> UC2
    Admin --> UC3
    Admin --> UC4
    Admin --> UC5
    Admin --> UC6
    Admin --> UC7
    Admin --> UC8
    Admin --> UC9

    PNS --> UC1
    PNS --> UC10
    PNS --> UC11
    PNS --> UC12
```

### 2.2 Ringkasan Aktor & Hak Akses (RBAC)

| Aktor | Hak Akses Utama | Pembatasan Sistem |
|:---|:---|:---|
| **Admin BKPSDM** (`role = admin`) | Mengakses Dashboard GIS, CRUD Master Data (PNS, Unit Kerja, Referensi Jabatan, Formasi Jabatan, User), mengatur Kriteria/Bobot/Subkriteria TOPSIS, menjalankan SPK Mode 1 & Mode 2, menyimpan & mencetak laporan PDF/Excel, serta menyetujui/menolak pengajuan ubah pin lokasi + KTP. | Wajib terautentikasi & melewati middleware `role:admin`. |
| **Pegawai PNS** (`role = asn`) | Login menggunakan NIP/Email, melihat profil kepegawaian (read-only), mengajukan perubahan pin titik domisili dengan wajib upload KTP, memantau riwayat status verifikasi pin, serta melihat Peta Rute OSRM & Rekomendasi Unit Kerja sesuai kriteria TOPSIS. | Tidak dapat melihat Dashboard GIS, tidak dapat mengubah data kepegawaian, tidak dapat mengakses modul Admin/TOPSIS Admin (otomatis redirect/403). |

---

## 3. Physical ERD (Skema Relasi Database) & Kamus Data

> **Gambar Diagram ERD Fisik (Resolusi Tinggi Siap Word):**
> Lihat file [erd_simutasi_gis.svg](file:///Users/diyanto/simutasi-asn/docs/diagrams/erd_simutasi_gis.svg) dan [erd_simutasi_gis.png](file:///Users/diyanto/simutasi-asn/docs/diagrams/erd_simutasi_gis.png).

### 3.1 Diagram ERD (Mermaid)

```mermaid
erDiagram
    users {
        bigint id PK
        varchar name
        varchar nip UK
        varchar email UK
        varchar password
        varchar role
        bigint asn_id FK
        timestamp created_at
        timestamp updated_at
    }

    unit_kerja {
        bigint id PK
        varchar kode_unit UK
        varchar nama_unit
        varchar kategori
        decimal kantor_lat
        decimal kantor_lng
        text alamat_kantor
        int kuota_formasi_kosong
        int bezetting_saat_ini
        int kebutuhan_abk
        timestamp created_at
        timestamp updated_at
    }

    master_jabatan {
        bigint id PK
        varchar kode_jabatan UK
        varchar siasn_id UK
        varchar nama_jabatan
        enum jenis_jabatan
        varchar jenjang_jabatan
        tinyint kelas_jabatan
        tinyint bup_usia
        text kualifikasi_pendidikan
        timestamp created_at
        timestamp updated_at
    }

    formasi_jabatan {
        bigint id PK
        bigint id_unit_kerja FK
        bigint id_master_jabatan FK
        int tahun_anggaran
        varchar nama_jabatan
        enum jenis_jabatan
        varchar jenjang_jabatan
        varchar kualifikasi_pendidikan
        int kebutuhan_abk
        int bezetting_riil
        int kuota_lowong
        enum status
        timestamp created_at
        timestamp updated_at
    }

    asn_master {
        bigint id PK
        varchar nip UK
        varchar nama
        varchar jabatan
        bigint id_unit_saat_ini FK
        bigint id_master_jabatan FK
        bigint id_formasi_jabatan FK
        enum jenis_jabatan
        varchar pangkat_golongan
        int masa_kerja_tahun
        date tgl_jabatan
        date tgl_cpns
        date tgl_pns
        varchar tingkat_pendidikan
        varchar pendidikan_terakhir
        decimal domisili_lat
        decimal domisili_lng
        varchar provinsi
        varchar kabupaten_kota
        varchar kecamatan
        varchar kelurahan_desa
        decimal jarak_ke_kantor_km
        enum zona_jarak
        timestamp created_at
        timestamp updated_at
    }

    topsis_kriteria {
        bigint id PK
        varchar kode_kriteria
        enum kategori_mode
        varchar parameter_key
        varchar nama_kriteria
        decimal bobot
        enum atribut
        tinyint is_active
        text keterangan
        timestamp created_at
        timestamp updated_at
    }

    riwayat_topsis {
        bigint id PK
        bigint user_id FK
        enum mode
        bigint target_id
        varchar target_label
        varchar radius_label
        int total_alternatif
        varchar top1_label
        decimal top1_vi
        longtext kriteria_snapshot
        longtext hasil_ranking
        text catatan
        timestamp created_at
        timestamp updated_at
    }

    pengajuan_ubah_lokasi {
        bigint id PK
        bigint id_asn FK
        bigint user_id FK
        decimal lat_lama
        decimal lng_lama
        decimal jarak_lama_km
        decimal lat_baru
        decimal lng_baru
        varchar provinsi_baru
        varchar kabupaten_kota_baru
        varchar kecamatan_baru
        varchar kelurahan_desa_baru
        decimal jarak_baru_km
        varchar ktp_path
        enum status
        text catatan_admin
        bigint verified_by FK
        timestamp verified_at
        timestamp created_at
        timestamp updated_at
    }

    rekomendasi_mutasi {
        bigint id PK
        bigint id_asn FK
        bigint id_unit_asal FK
        bigint id_unit_tujuan FK
        decimal jarak_asal_km
        decimal jarak_baru_km
        decimal selisih_hemat_jarak_km
        decimal nilai_preferensi_v
        int ranking
        enum status_usulan
        text catatan_baperjakat
        timestamp tanggal_kalkulasi
    }

    unit_kerja ||--o{ formasi_jabatan : "memiliki (1:N)"
    master_jabatan ||--o{ formasi_jabatan : "direferensikan (1:N)"
    unit_kerja ||--o{ asn_master : "menempatkan (1:N)"
    master_jabatan ||--o{ asn_master : "memangku (1:N)"
    formasi_jabatan ||--o{ asn_master : "mengisi (1:N)"
    asn_master ||--o| users : "akun login (1:0..1)"
    asn_master ||--o{ pengajuan_ubah_lokasi : "mengajukan (1:N)"
    users ||--o{ pengajuan_ubah_lokasi : "mengajukan/verifikasi (1:N)"
    users ||--o{ riwayat_topsis : "merekam (1:N)"
    asn_master ||--o{ rekomendasi_mutasi : "direkomendasikan (1:N)"
    unit_kerja ||--o{ rekomendasi_mutasi : "asal/tujuan (1:N)"
```

### 3.2 Kamus Data Ringkas (Data Dictionary)

| No | Nama Tabel | Primary Key | Foreign Key | Fungsi Utama |
|:---:|:---|:---|:---|:---|
| 1 | `users` | `id` | `asn_id` → `asn_master.id` | Autentikasi pengguna & pemisahan peran RBAC (`admin` / `asn`). |
| 2 | `unit_kerja` | `id` | — | Data master OPD/Unit Kerja beserta koordinat kantor (`kantor_lat`, `kantor_lng`) & alamat. |
| 3 | `master_jabatan` | `id` | — | Referensi baku Jabatan Pelaksana & Fungsional (unik komposit `nama_jabatan` + `jenjang_jabatan`, `kelas_jabatan` 1–12, kualifikasi pendidikan). |
| 4 | `formasi_jabatan` | `id` | `id_unit_kerja`, `id_master_jabatan` | Formasi ABK per unit kerja; `bezetting_riil`, `kuota_lowong`, dan `status` dihitung otomatis dari jumlah pemangku PNS. |
| 5 | `asn_master` | `id` | `id_unit_saat_ini`, `id_master_jabatan`, `id_formasi_jabatan` | Data induk Pegawai PNS, TMT Jabatan/CPNS/PNS, tingkat pendidikan, titik domisili spasial, wilayah administratif (Wilayah.id), jarak & zona. |
| 6 | `topsis_kriteria` | `id` | — | Definisi kriteria dinamis TOPSIS untuk Mode 1 (`pns_to_dinas`: C1–C5) dan Mode 2 (`dinas_to_pns`: C1–C4) beserta bobot ($\sum w_j = 1.00$) & atribut (`cost`/`benefit`). |
| 7 | `riwayat_topsis` | `id` | `user_id` → `users.id` | Arsip snapshot hasil perhitungan SPK TOPSIS (kriteria & hasil ranking JSON) untuk laporan PDF & Excel. |
| 8 | `pengajuan_ubah_lokasi` | `id` | `id_asn`, `user_id`, `verified_by` | Riwayat & antrean approval perubahan pin titik domisili mandiri PNS beserta file bukti KTP privat. |
| 9 | `rekomendasi_mutasi` | `id` | `id_asn`, `id_unit_asal`, `id_unit_tujuan` | Pencatatan usulan rekomendasi mutasi ke Sidang Baperjakat. |
| 10 | `master_lokasi` | `id` | — | Data titik pusat referensi kecamatan/wilayah. |
| 11 | `sso_tokens` | `token` | — | Tiket Single Sign-On one-time use (kedaluwarsa 2 menit). |

---

## 4. Class Diagram (Model, Service, Controller)

> **File Gambar Class Diagram Siap Insert ke MS Word:**
> - Versi PNG Resolusi Tinggi: [`docs/diagrams/class_diagram_simutasi_gis.png`](./diagrams/class_diagram_simutasi_gis.png)
> - Versi Vektor SVG (Tajam saat Diperbesar): [`docs/diagrams/class_diagram_simutasi_gis.svg`](./diagrams/class_diagram_simutasi_gis.svg)

```mermaid
classDiagram
    class TopsisService {
        +calculate(array alternatives, array criteria) array
    }

    class MutasiRuleService {
        +getRules() array
        +saveRules(float minJab, int minKerja, array extra) array
        +hitungMasaJabatanTahun(AsnMaster asn) float
        +hitungMasaKerjaTahun(AsnMaster asn) float
        +evaluasiUnitAsal(UnitKerja unit, array cache) array
        +deteksiLevelPendidikan(string teks, string mode) int
        +cariFormasiCocok(AsnMaster asn, Collection openFormasis) Collection
        +evaluasiFormasiUnitTujuan(AsnMaster asn, Collection unitFormasis) array
        +cekKelayakanAsn(AsnMaster asn) array
    }

    class HaversineService {
        +EARTH_RADIUS_KM = 6371.0
        +calculateDistance(float lat1, float lng1, float lat2, float lng2) float
        +classifyZone(float distanceKm) string
        +getZoneColor(string zone) string
    }

    class TopsisController {
        +index(Request req) View
        +simpanRiwayatTopsis(Request req) RedirectResponse
        +exportLaporanPdf(int id) View
        +exportLaporanExcel(int id) Response
        +destroyRiwayatTopsis(int id) RedirectResponse
    }

    class VerifikasiLokasiController {
        +index(Request req) View
        +approve(Request req, int id) RedirectResponse
        +reject(Request req, int id) RedirectResponse
        +showKtp(int id) Response
    }

    class AsnController {
        +index() View
        +store(Request req) RedirectResponse
        +update(Request req, int id) RedirectResponse
        +editLokasi(int id) View
        +updateLokasi(Request req, int id) RedirectResponse
    }

    class AsnMaster {
        +int id
        +string nip
        +string nama
        +string jenis_jabatan
        +float domisili_lat
        +float domisili_lng
        +unitSaatIni() BelongsTo
        +masterJabatan() BelongsTo
        +formasiJabatan() BelongsTo
        +pengajuanLokasi() HasMany
    }

    class FormasiJabatan {
        +int id
        +int kebutuhan_abk
        +int bezetting_riil
        +int kuota_lowong
        +string status
        +recalculateBezetting() void
    }

    class PengajuanUbahLokasi {
        +int id
        +float lat_lama
        +float lat_baru
        +string ktp_path
        +string status
        +asn() BelongsTo
        +verifikator() BelongsTo
    }

    class RiwayatTopsis {
        +int id
        +string mode
        +string target_label
        +array kriteria_snapshot
        +array hasil_ranking
        +user() BelongsTo
    }

    TopsisController --> TopsisService : menggunakan
    TopsisController --> MutasiRuleService : menggunakan
    TopsisController --> HaversineService : menggunakan
    TopsisController --> RiwayatTopsis : menyimpan/export
    VerifikasiLokasiController --> PengajuanUbahLokasi : verifikasi
    VerifikasiLokasiController --> HaversineService : hitung ulang jarak
    AsnController --> AsnMaster : CRUD
    AsnController --> PengajuanUbahLokasi : buat pengajuan
    AsnController --> FormasiJabatan : recalculateBezetting
    AsnMaster "1" --> "0..*" PengajuanUbahLokasi
```

---

## 5. Activity Diagrams (3 Alur Bisnis Utama)

### 5.1 Pengajuan Perubahan Pin Titik Lokasi Mandiri + Upload KTP & Approval Admin

```mermaid
flowchart TD
    Start([Mulai]) --> P1["PNS Login ke Portal SIMUTASI-GIS"]
    P1 --> P2["Buka Menu Profil & Titik Lokasi"]
    P2 --> P3["Geser Pin Peta / Pilih Wilayah.id 4 Tingkat"]
    P3 --> P4["Upload Foto/Scan KTP (JPG/PNG/PDF, Maks 5MB)"]
    P4 --> P5["Klik 'Ajukan Perubahan Pin & Upload KTP'"]
    P5 --> S1["Sistem Validasi File & Simpan ke pengajuan_ubah_lokasi (status = pending)"]
    S1 --> S2["Simpan KTP di Private Local Storage (RBAC)"]
    S2 --> A1["Admin BKPSDM Buka Menu 'Verifikasi Lokasi'"]
    A1 --> A2["Klik 'Verifikasi & KTP' -> Bandingkan Pin Lama vs Pin Baru & Baca KTP"]
    A2 --> D1{"Lokasi Sesuai KTP?"}
    D1 -- Ya (Setujui) --> A3["Admin Klik 'Verifikasi & Setujui'"]
    A3 --> S3["DB Transaction: Update asn_master (lat, lng, wilayah, jarak, zona) & status = disetujui"]
    D1 -- Tidak (Tolak) --> A4["Admin Isi Alasan & Klik 'Tolak'"]
    A4 --> S4["Update status = ditolak (Koordinat asn_master Tetap)"]
    S3 --> End1["PNS Melihat Status 'Terverifikasi' di Riwayat Pin"]
    S4 --> End2["PNS Melihat Status 'Ditolak' + Catatan di Riwayat Pin"]
    End1 --> Finish([Selesai])
    End2 --> Finish
```

### 5.2 Perhitungan SPK TOPSIS (Mode 1 & Mode 2) & Export Laporan

```mermaid
flowchart TD
    Start([Mulai]) --> A1["Admin Buka Menu 'Perhitungan SPK TOPSIS' (1 Halaman)"]
    A1 --> D1{"Pilih Mode SPK"}
    D1 -- Mode 1: PNS ke Dinas --> M1A["Pilih Pegawai PNS & Radius C1 (Default <= 10 km)"]
    M1A --> M1B["Sistem Ambil Union: Unit Berformasi Cocok + Unit Terdekat <= Radius"]
    M1B --> M1C["Evaluasi 5 Kriteria: C1 Jarak, C2 Masa Jabatan, C3 Masa Kerja, C4 Formasi, C5 Unit Asal"]
    D1 -- Mode 2: Dinas ke PNS --> M2A["Pilih Dinas / Unit Kerja A"]
    M2A --> M2B["Sistem Ambil PNS Unit A yang Memenuhi Masa Jabatan >= Batas Minimal"]
    M2B --> M2C["Evaluasi 4 Kriteria: C1 Jarak, C2 Masa Jabatan, C3 Masa Kerja, C4 Kebutuhan Unit A"]
    M1C --> T1["TopsisService::calculate() -> Matriks X, R, Y, A+/A-, D+/D-, Vi"]
    M2C --> T1
    T1 --> V1["Tampilkan Peta Rute OSRM + Tabel Ranking + Rincian 6 Tab TOPSIS"]
    V1 --> D2{"Simpan ke Laporan?"}
    D2 -- Ya --> S1["Klik 'Simpan ke Laporan (PDF/Excel)' -> Simpan Snapshot ke riwayat_topsis"]
    S1 --> E1["Buka Tab 'Riwayat & Laporan' -> Cetak PDF / Download Excel (.xls)"]
    D2 -- Tidak --> Finish([Selesai])
    E1 --> Finish
```

---

## 6. Sequence Diagrams (2 Alur Interaksi Utama)

### 6.1 Sequence Diagram: Eksekusi SPK TOPSIS & Visualisasi OSRM

```mermaid
sequenceDiagram
    actor Admin
    participant View as Halaman SPK (topsis/index)
    participant Ctrl as TopsisController
    participant Rule as MutasiRuleService
    participant Hav as HaversineService
    participant Topsis as TopsisService
    participant DB as MariaDB
    participant OSRM as OSRM Routing API

    Admin->>View: Pilih Mode 1/2 & Target (PNS/Dinas) + Klik Tampilkan
    View->>Ctrl: GET /topsis?mode=...&asn_id=...
    Ctrl->>DB: Ambil Data Target, Alternatif & Bobot topsis_kriteria
    DB-->>Ctrl: Data Master & Bobot Aktif
    Ctrl->>Rule: cekKelayakanAsn(), evaluasiFormasiUnitTujuan(), evaluasiUnitAsal()
    Rule-->>Ctrl: Skor C2, C3, C4, C5 & Status Syarat Mutlak
    Ctrl->>Hav: calculateDistance(domisili, kantor)
    Hav-->>Ctrl: Jarak (C1)
    Ctrl->>Topsis: calculate(alternatives, criteriaWeights)
    Topsis-->>Ctrl: Ranked List + Details (X, R, Y, A+, A-, D+, D-, Vi)
    Ctrl-->>View: Render Peta, Tabel Ranking & Rincian 6 Tab TOPSIS
    View->>OSRM: Fetch GeoJSON Driving Route untuk Rank #1 / Unit Terpilih
    OSRM-->>View: Polyline Jalan Raya + Jarak Riil & Durasi Menit
    Admin->>View: Klik "Simpan ke Laporan (PDF/Excel)"
    View->>Ctrl: POST /topsis/simpan-riwayat
    Ctrl->>DB: INSERT INTO riwayat_topsis
    DB-->>Ctrl: Record Tersimpan
    Ctrl-->>Admin: Redirect ke Tab Riwayat & Laporan (Siap Export PDF/Excel)
```

### 6.2 Sequence Diagram: Verifikasi Perubahan Pin Lokasi + KTP

```mermaid
sequenceDiagram
    actor PNS
    actor Admin
    participant AsnCtrl as AsnController
    participant VerCtrl as VerifikasiLokasiController
    participant Storage as Private Local Storage
    participant DB as MariaDB

    PNS->>AsnCtrl: PUT /asn/{id}/update-lokasi (lat, lng, wilayah, ktp_file)
    AsnCtrl->>Storage: Simpan KTP di storage/app/ktp_lokasi/
    AsnCtrl->>DB: INSERT pengajuan_ubah_lokasi (status='pending')
    AsnCtrl-->>PNS: Notifikasi Menunggu Verifikasi Admin

    Admin->>VerCtrl: GET /verifikasi-lokasi
    VerCtrl->>DB: SELECT pengajuan_ubah_lokasi + relasi ASN
    Admin->>VerCtrl: GET /verifikasi-lokasi/{id}/ktp (Cek RBAC Admin/Owner)
    VerCtrl->>Storage: Baca File KTP Privat
    Storage-->>Admin: Tampilkan Gambar/PDF KTP + Peta Pin Lama vs Baru
    Admin->>VerCtrl: POST /verifikasi-lokasi/{id}/approve
    VerCtrl->>DB: Transaction: UPDATE asn_master + UPDATE pengajuan (status='disetujui')
    VerCtrl-->>Admin: Notifikasi Pin Lokasi Terverifikasi
```

---

## 7. Flowchart Algoritma TOPSIS & Aturan Mutasi

### 7.1 Flowchart Perhitungan TOPSIS (Bab 3 Metodologi)

```mermaid
flowchart TD
    S([Mulai]) --> I1["Input Matriks Keputusan X (m alternatif x n kriteria) & Bobot W (sum W = 1.00)"]
    I1 --> L1["Langkah 1: Pembagi Normalisasi Euclidean\n|X_j| = sqrt(sum(x_ij^2))"]
    L1 --> L2["Langkah 2: Matriks Ternormalisasi (R)\nr_ij = x_ij / |X_j|"]
    L2 --> L3["Langkah 3: Matriks Terbobot (Y)\ny_ij = w_j * r_ij"]
    L3 --> L4["Langkah 4: Solusi Ideal Positif (A+) & Negatif (A-)\nBenefit: A+ = max, A- = min | Cost: A+ = min, A- = max"]
    L4 --> L5["Langkah 5: Jarak Separasi Euclidean\nD_i+ = sqrt(sum((y_ij - y_j+)^2))\nD_i- = sqrt(sum((y_ij - y_j-)^2))"]
    L5 --> L6["Langkah 6: Nilai Preferensi Relatif (V_i)\nV_i = D_i- / (D_i+ + D_i-)"]
    L6 --> Sort["Urutkan Descending berdasarkan V_i (Rank #1 = V_i Terbesar)"]
    Sort --> E([Selesai])
```

### 7.2 Flowchart Aturan Kesesuaian Jabatan (Kriteria C4)

```mermaid
flowchart TD
    S([Cek Formasi Jabatan PNS]) --> J{"Jenis Jabatan PNS?"}
    J -- Fungsional --> F1{"Nama Jabatan & Jenjang Sama?"}
    F1 -- Ya --> Q1{"kuota_lowong > 0?"}
    Q1 -- Ya --> OK1["Status: Tersedia (Skor C4 = 2)"]
    Q1 -- Tidak --> FULL1["Status: Penuh (Skor C4 = 1)"]
    F1 -- Tidak --> NO1["Status: Tidak Tersedia (Skor C4 = 0)"]

    J -- Pelaksana --> P1{"Formasi Tujuan = Pelaksana?"}
    P1 -- Tidak --> NO2["Status: Tidak Tersedia (Skor C4 = 0)"]
    P1 -- Ya --> P2{"Kelas Tujuan <= Kelas PNS?"}
    P2 -- Ya (Sama / Turun) --> Q2{"kuota_lowong > 0?"}
    P2 -- Tidak (Naik Kelas) --> P3{"Tingkat Pendidikan PNS >= Kualifikasi Jabatan?"}
    P3 -- Ya --> Q2
    P3 -- Tidak --> NO2
    Q2 -- Ya --> OK2["Status: Tersedia (Skor C4 = 2)"]
    Q2 -- Tidak --> FULL2["Status: Penuh (Skor C4 = 1)"]
```

### 7.3 Formulasi Matematis (Siap Kutip Bab 3)
1. **Normalisasi Euclidean ($R$):**
   $$r_{ij} = \frac{x_{ij}}{\sqrt{\sum_{i=1}^{m} x_{ij}^2}}$$
2. **Matriks Ternormalisasi Terbobot ($Y$):**
   $$y_{ij} = w_j \cdot r_{ij}, \quad \sum_{j=1}^{n} w_j = 1$$
3. **Solusi Ideal Positif ($A^+$) & Negatif ($A^-$):**
   $$y_j^+ = \begin{cases} \max_i y_{ij}, & j \in \text{Benefit} \\ \min_i y_{ij}, & j \in \text{Cost} \end{cases}, \qquad y_j^- = \begin{cases} \min_i y_{ij}, & j \in \text{Benefit} \\ \max_i y_{ij}, & j \in \text{Cost} \end{cases}$$
4. **Jarak Separasi Euclidean ($D_i^+$, $D_i^-$):**
   $$D_i^+ = \sqrt{\sum_{j=1}^{n} (y_{ij} - y_j^+)^2}, \qquad D_i^- = \sqrt{\sum_{j=1}^{n} (y_{ij} - y_j^-)^2}$$
5. **Nilai Preferensi Relatif ($V_i$):**
   $$V_i = \frac{D_i^-}{D_i^+ + D_i^-}, \qquad V_i \in [0, 1]$$
6. **Klasifikasi Kebutuhan Pegawai Unit Saat Ini ($C_5$ Mode 1 / $C_4$ Mode 2):**
   $$\text{Persentase} = \frac{\text{Bezetting}}{\text{ABK}} \times 100\%, \quad \text{Lowong} = \text{Bezetting} - \text{ABK}$$
   - **Lengkap:** $\ge 100\%$ (Skor `3`)
   - **Cukup:** $\ge 50\%$ dan $< 100\%$ (Skor `2`) — *contoh: Bezetting 10, ABK 12, Lowong `-2` (83,3%) = Cukup*
   - **Kurang:** $< 50\%$ (Skor `1`)

---

## 8. Tabel Pengujian Black-Box (Bab 4)

| No | Modul / Fitur | Skenario Pengujian | Hasil yang Diharapkan | Status |
|:---:|:---|:---|:---|:---:|
| 1 | Autentikasi & RBAC | Login sebagai PNS lalu mengakses `/dashboard` atau `/topsis` | Otomatis diarahkan ke `/simulasi-mandiri` atau ditolak (403); menu Admin tidak muncul di sidebar. | **Valid** |
| 2 | Master Jabatan | Tambah 2 jabatan dengan nama sama namun jenjang berbeda | Berhasil tersimpan berkat unique constraint komposit `(nama_jabatan, jenjang_jabatan)`. | **Valid** |
| 3 | Formasi Jabatan | Tambah/edit PNS pada suatu formasi unit kerja | `bezetting_riil`, `kuota_lowong`, dan `status` (`terbuka`/`terisi`) terhitung ulang otomatis. | **Valid** |
| 4 | Wilayah.id 4 Tingkat | Pilih Provinsi → Kab/Kota → Kecamatan → Desa/Kelurahan | Dropdown bertingkat memuat data riil se-Indonesia 1x klik dengan cache & fallback SSL. | **Valid** |
| 5 | Pengajuan Pin + KTP | PNS ubah pin & upload KTP → Admin klik Setujui / Tolak | Status `pending` → koordinat `asn_master` hanya berubah setelah Admin menyetujui; tercatat di riwayat. | **Valid** |
| 6 | SPK TOPSIS Mode 1 | Pilih PNS + Radius C1 (`≤ 10 km`) | Menampilkan gabungan unit berformasi cocok + unit terdekat dalam radius, lengkap dengan 6 tab rincian TOPSIS. | **Valid** |
| 7 | SPK TOPSIS Mode 2 | Pilih Dinas A | Menampilkan hanya PNS yang bertugas di Dinas A (lolos syarat masa jabatan) dengan 4 kriteria TOPSIS. | **Valid** |
| 8 | Arsip & Laporan | Klik Simpan ke Laporan → Export PDF & Export Excel | Record tersimpan di `riwayat_topsis`, halaman cetak PDF rapi berkop BKPSDM, file `.xls` terunduh sempurna. | **Valid** |

---

## 9. Penjelasan Teknis Haversine Formula vs OSRM (Siap Kutip Bab 3 & Bab 4)

> **Versi PDF Siap Cetak / Kirim:** [`docs/PANDUAN_SKRIPSI_HAVERSINE_VS_OSRM.pdf`](./PANDUAN_SKRIPSI_HAVERSINE_VS_OSRM.pdf)

### 9.1 Peran Hybrid Spasial pada SIMUTASI-GIS
1. **Backend PHP (`app/Services/HaversineService.php`) — Formula Haversine ($R = 6.371,0\text{ km}$):**
   Digunakan untuk menghitung jarak seluruh pasangan alternatif secara lokal dan cepat pada matriks kriteria `C1` (TOPSIS Mode 1 & Mode 2), penghitungan jarak awal pegawai, serta klasifikasi zona (`Dekat < 5 km`, `Sedang 5–20 km`, `Jauh > 20 km`).
2. **Frontend Peta GIS (Leaflet JS) — OSRM (*Open Source Routing Machine*):**
   Digunakan pada peta interaktif melalui endpoint `https://router.project-osrm.org/route/v1/driving/{lng1},{lat1};{lng2},{lat2}?overview=full&geometries=geojson` untuk menampilkan rute jalan raya riil, jarak tempuh jalan raya (`route.distance / 1000`), dan estimasi waktu tempuh (`Math.round(route.duration / 60)` menit). Apabila API OSRM tidak terjangkau, peta melakukan *fallback* ke garis lurus Haversine.

### 9.2 Dari Mana Angka Jarak OSRM Berasal?
OSRM tidak memakai rumus trigonometri tunggal, melainkan **graf jaringan jalan OpenStreetMap** $G=(V,E)$:
1. Koordinat asal dan tujuan di-*snap* (*map matching*) ke simpul ruas jalan terdekat pada graf OSM.
2. Mesin OSRM mencari lintasan jalan raya terpendek ($P^*$) dengan algoritma *Contraction Hierarchies / Dijkstra* dan menjumlahkan panjang seluruh segmen jalan dalam satuan meter: $d_{\text{OSRM}} = \sum_{e \in P^*} \text{length}(e)$.
3. Nilai `routes[0].distance` (meter) dibagi `1000` pada JavaScript sehingga menghasilkan jarak dalam kilometer.

### 9.3 Tabel Perbandingan Uji Nyata (Haversine vs OSRM)

| No | Pegawai (Titik Asal) | Unit Kerja (Tujuan) | Haversine (Garis Lurus) | OSRM (Rute Jalan) | Waktu Tempuh | Selisih Rute |
|:---:|:---|:---|---:|---:|---:|---:|
| 1 | Ipang Abdul Gaffar Wahid (`-6.834504, 108.228304`) | SMP Negeri 2 Tukdana (`-6.582781, 108.295160`) | `28,95 km` | `40,44 km` | `44 menit` | `+11,49 km` |
| 2 | Eva Midiawati (`-6.708856, 108.551108`) | SD Negeri Cidempet 2 (`-6.351423, 108.268286`) | `50,56 km` | `60,20 km` | `53 menit` | `+9,64 km` |
| 3 | Elia Tri Budiarintoko (`-6.708724, 108.552356`) | SMP Negeri 2 Sliyeg (`-6.481814, 108.341628`) | `34,33 km` | `44,25 km` | `37 menit` | `+9,92 km` |
