# Entity Relationship Diagram (ERD) Terbaru — SIMUTASI-GIS

> **File Gambar Siap Tempel Skripsi (Resolusi Tinggi):**
> - PNG (`1880 × 1340 px`): `docs/diagrams/erd_simutasi_gis.png`
> - SVG (Vektor / Anti-Pecah): `docs/diagrams/erd_simutasi_gis.svg`

---

## 1. Diagram ERD (Mermaid `erDiagram`)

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
        date tgl_jabatan
        date tgl_cpns
        decimal domisili_lat
        decimal domisili_lng
        varchar provinsi
        varchar kabupaten_kota
        varchar kecamatan
        varchar kelurahan_desa
        decimal jarak_ke_kantor_km
        enum zona_jarak
    }

    unit_kerja {
        bigint id PK
        varchar kode_unit UK
        varchar nama_unit
        varchar kategori
        decimal kantor_lat
        decimal kantor_lng
        varchar provinsi
        varchar kabupaten_kota
        varchar kecamatan
        varchar kelurahan_desa
        text alamat_kantor
        int bezetting_saat_ini
        int kebutuhan_abk
        int kuota_formasi_kosong
    }

    formasi_jabatan {
        bigint id PK
        bigint id_unit_kerja FK
        bigint id_master_jabatan FK
        int tahun_anggaran
        varchar periode
        varchar nama_jabatan
        enum jenis_jabatan
        varchar jenjang_jabatan
        int kebutuhan_abk
        int bezetting_riil
        int kuota_lowong
        enum status
    }

    master_jabatan {
        bigint id PK
        varchar kode_jabatan UK
        varchar siasn_id UK
        varchar nama_jabatan
        enum jenis_jabatan
        varchar jenjang_jabatan
        tinyint kelas_jabatan
        text kualifikasi_pendidikan
    }

    topsis_kriteria {
        bigint id PK
        enum kategori_mode
        varchar kode_kriteria
        varchar parameter_key
        varchar nama_kriteria
        decimal bobot
        enum atribut
        tinyint is_active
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
        bigint verified_by FK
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
    }

    users ||--o| asn_master : "profil (asn_id)"
    users ||--o{ riwayat_topsis : "menyimpan"
    users ||--o{ pengajuan_ubah_lokasi : "mengajukan / verifikasi"
    unit_kerja ||--o{ asn_master : "bertugas di"
    unit_kerja ||--o{ formasi_jabatan : "memiliki"
    master_jabatan ||--o{ formasi_jabatan : "merujuk"
    master_jabatan ||--o{ asn_master : "jabatan"
    asn_master ||--o{ pengajuan_ubah_lokasi : "ajukan ubah pin"
    asn_master ||--o{ rekomendasi_mutasi : "usulan mutasi"
    unit_kerja ||--o{ rekomendasi_mutasi : "asal / tujuan"
```

---

## 2. Daftar 9 Tabel Inti & Relasinya
1. **`users`:** Akun autentikasi Admin BKPSDM (`role = admin`) dan Pegawai PNS (`role = asn`, tertaut ke `asn_master.id`).
2. **`asn_master`:** Data induk PNS lengkap beserta titik koordinat domisili (`domisili_lat/lng`), wilayah 4 tingkat, TMT jabatan/CPNS, dan relasi unit kerja + jabatan.
3. **`unit_kerja`:** Master OPD/UPTD/Sekolah beserta koordinat kantor (`kantor_lat/lng`), wilayah 4 tingkat (`provinsi`, `kabupaten_kota`, `kecamatan`, `kelurahan_desa`), dan agregasi Bezetting/ABK.
4. **`formasi_jabatan`:** Rincian kuota ABK, bezetting riil, dan lowongan jabatan per unit kerja.
5. **`master_jabatan`:** Referensi baku nomenklatur & kelas jabatan standar SIASN BKN.
6. **`topsis_kriteria`:** Konfigurasi kriteria & bobot dinamis TOPSIS untuk **Model 1 (`dinas_to_pns`)** dan **Model 2 (`pns_to_dinas`)**.
7. **`riwayat_topsis`:** Arsip snapshot hasil perhitungan SPK TOPSIS (termasuk Tanggal Cut-Off) untuk kebutuhan export laporan PDF & Excel.
8. **`pengajuan_ubah_lokasi`:** Riwayat pengajuan perubahan pin domisili PNS beserta bukti KTP, jarak OSRM lama/baru, dan status verifikasi Admin BKPSDM.
9. **`rekomendasi_mutasi`:** Pencatatan usulan rekomendasi mutasi untuk sidang Baperjakat.
