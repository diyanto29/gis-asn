# Class Diagram Terbaru — SIMUTASI-GIS (Final Skripsi Edition)

> **File Gambar Siap Tempel Skripsi (Resolusi Tinggi):**
> - PNG (`2240 × 1520 px`): `docs/diagrams/class_diagram_simutasi_gis.png`
> - SVG (Vektor / Anti-Pecah): `docs/diagrams/class_diagram_simutasi_gis.svg`

---

## 1. Diagram UML (Mermaid `classDiagram`)

```mermaid
classDiagram
    direction TB

    %% ==================== LAYER 1: CONTROLLERS ====================
    class TopsisController {
        <<Controller>>
        -OsrmService osrm
        -HaversineService haversine
        -TopsisService topsis
        -MutasiRuleService mutasiRule
        +index(Request) View
        #buildDinasToPnsData(Request) array
        #buildPnsToDinasData(Request) array
        #resolveCutOffDate(Request) string
        +simpanRiwayatTopsis(Request) Redirect
        +exportLaporanPdf(int) View
        +exportLaporanExcel(int) Response
    }

    class SimulasiMandiriController {
        <<Controller>>
        -OsrmService osrm
        -HaversineService haversine
        -TopsisService topsis
        -MutasiRuleService mutasiRule
        +index(Request) View
        +ajukan(Request) Redirect
    }

    class AsnController {
        <<Controller>>
        -HaversineService haversine
        -OsrmService osrm
        +index(Request) View
        +store(Request) Redirect
        +show(int) View
        +update(Request, int) Redirect
        +editLokasi(int) View
        +updateLokasi(Request, int) Redirect
    }

    class VerifikasiLokasiController {
        <<Controller>>
        -HaversineService haversine
        -OsrmService osrm
        +index(Request) View
        +approve(Request, int) Redirect
        +reject(Request, int) Redirect
        +showKtp(int) Response
    }

    class KriteriaController {
        <<Controller>>
        +index(Request) View
        +store(Request) Redirect
        +update(Request, int) Redirect
        +updateBobot(Request) Redirect
        +toggle(int) Redirect
    }

    class UnitKerjaController {
        <<Controller>>
        +index(Request) View
        +create() View
        +store(Request) Redirect
        +edit(int) View
        +update(Request, int) Redirect
        +destroy(int) Redirect
    }

    %% ==================== LAYER 2: SERVICES ====================
    class TopsisService {
        <<Service>>
        +calculate(array alternatives, array criteria) array
    }

    class MutasiRuleService {
        <<Service>>
        -string SETTINGS_RELATIVE_PATH
        +getRules() array
        +saveRules(float, int, array) array
        +hitungYearFracActualActual(date, string) float
        +cariFormasiCocok(AsnMaster, Collection) Collection
        +evaluasiFormasiUnitTujuan(AsnMaster, Collection) array
        +evaluasiKebutuhanUnitTujuan(UnitKerja) array
        +evaluasiKesesuaianWilayah(AsnMaster, UnitKerja) array
        +evaluasiWilayahMode2(AsnMaster, UnitKerja) array
        +cekKelayakanAsn(AsnMaster, string) array
    }

    class OsrmService {
        <<Service>>
        -string BASE_URL
        -int CACHE_TTL_DAYS
        -HaversineService haversine
        +calculateRoute(float, float, float, float) array
        +calculateBatchRoutes(array pairs) array
    }

    class HaversineService {
        <<Service>>
        +float EARTH_RADIUS_KM
        +calculateDistance(float, float, float, float) float
        +classifyZone(float) string
        +getZoneColor(string) string
    }

    %% ==================== LAYER 3: MODELS ====================
    class User {
        <<Model>>
        +bigint id
        +string name
        +string nip
        +string email
        +enum role
        +bigint asn_id
        +asn() BelongsTo
        +isAdmin() bool
        +isAsn() bool
    }

    class AsnMaster {
        <<Model>>
        +bigint id
        +string nip
        +string nama
        +string jabatan
        +bigint id_master_jabatan
        +bigint id_formasi_jabatan
        +bigint id_unit_saat_ini
        +date tgl_jabatan
        +date tgl_cpns
        +decimal domisili_lat
        +decimal domisili_lng
        +string provinsi
        +string kabupaten_kota
        +string kecamatan
        +string kelurahan_desa
        +decimal jarak_ke_kantor_km
        +enum zona_jarak
        +unitSaatIni() BelongsTo
        +masterJabatan() BelongsTo
        +formasiJabatan() BelongsTo
        +pengajuanLokasi() HasMany
    }

    class UnitKerja {
        <<Model>>
        +bigint id
        +string kode_unit
        +string nama_unit
        +string kategori
        +decimal kantor_lat
        +decimal kantor_lng
        +string provinsi
        +string kabupaten_kota
        +string kecamatan
        +string kelurahan_desa
        +int bezetting_saat_ini
        +int kebutuhan_abk
        +int kuota_formasi_kosong
        +pegawai() HasMany
        +formasiJabatan() HasMany
        +syncKuotaFormasi() void
    }

    class FormasiJabatan {
        <<Model>>
        +bigint id
        +bigint id_unit_kerja
        +bigint id_master_jabatan
        +int tahun_anggaran
        +string nama_jabatan
        +enum jenis_jabatan
        +string jenjang_jabatan
        +int kebutuhan_abk
        +int bezetting_riil
        +int kuota_lowong
        +enum status
        +unitKerja() BelongsTo
        +masterJabatan() BelongsTo
        +recalculateBezetting() void
    }

    class MasterJabatan {
        <<Model>>
        +bigint id
        +string kode_jabatan
        +string siasn_id
        +string nama_jabatan
        +enum jenis_jabatan
        +string jenjang_jabatan
        +int kelas_jabatan
        +asns() HasMany
        +formasis() HasMany
    }

    class TopsisKriteria {
        <<Model>>
        +bigint id
        +enum kategori_mode
        +string kode_kriteria
        +string parameter_key
        +string nama_kriteria
        +decimal bobot
        +enum atribut
        +boolean is_active
        +scopeDinasToPns(Builder)
        +scopePnsToDinas(Builder)
    }

    class RiwayatTopsis {
        <<Model>>
        +bigint id
        +bigint user_id
        +enum mode
        +bigint target_id
        +string target_label
        +string radius_label
        +int total_alternatif
        +string top1_label
        +decimal top1_vi
        +json kriteria_snapshot
        +json hasil_ranking
        +user() BelongsTo
    }

    class PengajuanUbahLokasi {
        <<Model>>
        +bigint id
        +bigint id_asn
        +bigint user_id
        +decimal lat_lama
        +decimal lng_lama
        +decimal jarak_lama_km
        +decimal lat_baru
        +decimal lng_baru
        +decimal jarak_baru_km
        +string ktp_path
        +enum status
        +bigint verified_by
        +asn() BelongsTo
        +pengaju() BelongsTo
        +verifikator() BelongsTo
    }

    class RekomendasiMutasi {
        <<Model>>
        +bigint id
        +bigint id_asn
        +bigint id_unit_asal
        +bigint id_unit_tujuan
        +decimal jarak_baru_km
        +decimal nilai_preferensi_v
        +int ranking
        +enum status_usulan
        +asn() BelongsTo
        +unitAsal() BelongsTo
        +unitTujuan() BelongsTo
    }

    %% ==================== RELASI ====================
    TopsisController ..> TopsisService : use
    TopsisController ..> MutasiRuleService : use
    TopsisController ..> OsrmService : use
    SimulasiMandiriController ..> TopsisService : use
    SimulasiMandiriController ..> MutasiRuleService : use
    SimulasiMandiriController ..> OsrmService : use
    AsnController ..> OsrmService : use
    AsnController ..> HaversineService : use
    VerifikasiLokasiController ..> OsrmService : use
    VerifikasiLokasiController ..> HaversineService : use
    KriteriaController ..> TopsisKriteria : manage
    KriteriaController ..> MutasiRuleService : use
    OsrmService ..> HaversineService : fallback

    User "1" -- "0..1" AsnMaster : profil
    User "1" -- "0..*" RiwayatTopsis : menyimpan
    AsnMaster "1" -- "0..*" PengajuanUbahLokasi : ajukan
    AsnMaster "1" -- "0..*" RekomendasiMutasi : rekomendasi
    AsnMaster "0..*" -- "1" UnitKerja : bertugas di
    UnitKerja "1" -- "0..*" FormasiJabatan : memiliki
    FormasiJabatan "0..*" -- "1" MasterJabatan : merujuk
    RekomendasiMutasi "0..*" -- "1" UnitKerja : asal / tujuan
```

---

## 2. Ringkasan Pembaruan Arsitektur Terbaru
1. **Penambahan `OsrmService` (`<<Service>>`):** Mesin kalkulasi jarak rute jalan raya riil via OSRM Route API (`driving`) secara paralel (`Http::pool`) dengan cache 30 hari dan failover otomatis ke `HaversineService`. Digunakan sebagai kriteria **C1 (Jarak OSRM)** pada `TopsisController`, `SimulasiMandiriController`, `AsnController`, dan `VerifikasiLokasiController`.
2. **Pembaruan `MutasiRuleService` (`<<Service>>`):** Mendukung perhitungan presisi `YEARFRAC` (`hitungYearFracActualActual`) berbasis **Tanggal Cut-Off**, evaluasi **C4 Wilayah Model 1** (`evaluasiWilayahMode2` — *Cost*), **C4 Wilayah Model 2** (`evaluasiKesesuaianWilayah` — *Benefit*), serta subkriteria dinamis yang dapat diedit Admin.
3. **Pembaruan `UnitKerja` & `RiwayatTopsis` (`<<Model>>`):** Penambahan kolom wilayah administratif terpisah (`provinsi`, `kabupaten_kota`, `kecamatan`, `kelurahan_desa`) pada `UnitKerja` serta pencatatan arsip snapshot hasil SPK & export PDF/Excel pada `RiwayatTopsis`.
