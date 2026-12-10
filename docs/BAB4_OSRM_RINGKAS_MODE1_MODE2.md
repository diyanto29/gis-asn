# BAB 4 — TAHAPAN PERHITUNGAN JARAK OSRM KE MATRIKS TOPSIS (MODE 1 & MODE 2)

> **Versi Ringkas & Praktis untuk Bab 4 Skripsi**  
> Menjelaskan alur mulai dari membaca 2 titik koordinat (Domisili PNS dan Unit Kerja), menghitung jarak rute jalan raya melalui **OSRM**, hingga memasukkan nilai **Jarak (km)** ke kolom **C1** pada perhitungan **TOPSIS Mode 1** dan **Mode 2**.

---

## 1. Alur Ringkas (4 Tahap)

Proses penentuan jarak spasial hingga masuk ke perhitungan pemeringkatan TOPSIS berjalan melalui 4 tahap berurutan:

1. **Membaca 2 Pasang Koordinat dari Database**  
   Sistem mengambil titik koordinat geografis (`latitude, longitude`) dari dua lokasi:
   - **Titik 1 (Domisili PNS):** kolom `domisili_lat` dan `domisili_lng` pada tabel `asn_master`.
   - **Titik 2 (Lokasi Unit Kerja):** kolom `kantor_lat` dan `kantor_lng` pada tabel `unit_kerja`.

2. **Mengirim Permintaan Rute ke OSRM (*Open Source Routing Machine*)**  
   Kedua titik koordinat dikirim ke layanan *routing* OSRM menggunakan profil kendaraan bermotor (`driving`) dengan format urutan `longitude,latitude`:
   ```text
   https://router.project-osrm.org/route/v1/driving/{lng_asal},{lat_asal};{lng_tujuan},{lat_tujuan}?overview=full&geometries=geojson
   ```
   OSRM memetakan kedua titik ke ruas jalan raya terdekat pada peta *OpenStreetMap* lalu mencari rute tercepat mengikuti jaringan jalan riil (bukan garis lurus).

3. **Membaca Hasil Jarak (km) & Menggambar Rute pada Peta**  
   OSRM mengembalikan respons JSON berisi panjang rute dalam satuan **meter** (`routes[0].distance`) dan estimasi waktu tempuh dalam **detik** (`routes[0].duration`). Sistem mengonversinya menjadi kilometer:
   $$\text{Jarak (km)} = \frac{\text{distance (meter)}}{1000}$$
   Garis rute jalan raya (*polyline*) ditampilkan pada peta interaktif Leaflet, sedangkan nilai **Jarak (km)** (2 angka di belakang koma) disimpan sebagai nilai kriteria **C1**.

4. **Memasukkan Nilai Jarak (km) ke Kolom C1 Perhitungan TOPSIS**  
   Nilai **Jarak (km)** otomatis mengisi kolom **C1 (Jarak)** pada Matriks Keputusan ($X$) untuk kedua mode SPK dengan peran atribut yang berbeda:
   - **Mode 1 (PNS $\rightarrow$ Unit Kerja):** C1 bersifat **Cost** (bobot **35%**) $\rightarrow$ *semakin kecil jarak (dekat dari rumah), semakin tinggi prioritas unit kerja tujuan*.
   - **Mode 2 (Unit Kerja $\rightarrow$ PNS):** C1 bersifat **Benefit** (bobot **35%**) $\rightarrow$ *semakin besar jarak (jauh dari kantor saat ini), semakin tinggi prioritas PNS untuk dimutasi/rotasi*.

---

## 2. Contoh Penerapan pada Mode 1 (PNS Mencari Unit Kerja)

- **Data PNS:** ADI RIYANTO (`Guru Ahli Pertama`, unit asal `SMP NEGERI 1 KARANGAMPEL`)
- **Koordinat Domisili PNS:** `-6.460668, 108.455892` (Desa Mundu, Kec. Karangampel)
- **Atribut C1 (Jarak):** **Cost** — Bobot **0,35 (35%)**

**Contoh pemanggilan OSRM untuk Alternatif #1 (`SD NEGERI KAPLONGAN 2`):**
```text
GET https://router.project-osrm.org/route/v1/driving/108.455892,-6.460668;108.443928,-6.492483
```
Diperoleh jarak tempuh **3,78 km**, lalu nilai `3,78` langsung dimasukkan ke kolom **C1 (Jarak)** Matriks Keputusan TOPSIS bersama kriteria C2, C3, dan C4:

| No | Alternatif Unit Kerja Tujuan | Koordinat Unit Kerja (`lat, lng`) | **C1: Jarak (km)** *(Cost, 35%)* | C2: Formasi *(Benefit, 20%)* | C3: Kebutuhan Unit *(Cost, 20%)* | C4: Wilayah *(Benefit, 25%)* | Nilai $V_i$ | Rank |
| :-: | :--- | :---: | :---: | :---: | :---: | :---: | :---: | :-: |
| 1 | SD NEGERI KAPLONGAN 2 | `-6.492483, 108.443928` | **3,78** | 1 *(1 lowong)* | 2 *(5/8 = 62,5%)* | 2 *(Kec. Sama, Desa Beda)* | **0,7819** | **#1** |
| 2 | SMP NEGERI 2 SLIYEG | `-6.481814, 108.341628` | **12,84** | 1 *(1 lowong)* | 2 *(5/8 = 62,5%)* | 1 *(Beda Kec.)* | **0,6377** | **#2** |
| 3 | SMP NEGERI 2 TUKDANA | `-6.582781, 108.295160` | **22,35** | 2 *(2 lowong)* | 1 *(5/10 = 50,0%)* | 1 *(Beda Kec.)* | **0,5943** | **#3** |
| 4 | SD NEGERI CIDEMPET 2 | `-6.351423, 108.268286` | **24,03** | 2 *(2 lowong)* | 1 *(5/12 = 41,7%)* | 1 *(Beda Kec.)* | **0,5718** | **#4** |
| 5 | SMP NEGERI 1 ANJATAN | `-6.378457, 107.959748` | **55,58** | 1 *(1 lowong)* | 2 *(5/8 = 62,5%)* | 1 *(Beda Kec.)* | **0,0000** | **#5** |

**Kesimpulan Mode 1:** `SD NEGERI KAPLONGAN 2` memperoleh peringkat **#1** ($V_i = 0,7819$) karena memiliki jarak tempuh paling dekat (**3,78 km**) dan berada di kecamatan yang sama dengan domisili PNS.

---

## 3. Contoh Penerapan pada Mode 2 (Unit Kerja Mencari PNS Prioritas Mutasi)

- **Data Unit Kerja:** BKPSDM Kabupaten XYZ
- **Koordinat Kantor BKPSDM:** `-6.327493, 108.322440` (Kec. Indramayu)
- **Tanggal Cut-Off Perhitungan:** `09 Desember 2026`
- **Atribut C1 (Jarak):** **Benefit** — Bobot **0,35 (35%)**

**Contoh pemanggilan OSRM untuk Alternatif #1 (`PNS2` — domisili luar kabupaten):**
```text
GET https://router.project-osrm.org/route/v1/driving/108.532720,-6.664280;108.322440,-6.327493
```
Diperoleh jarak tempuh **44,07 km**, lalu nilai `44,07` langsung dimasukkan ke kolom **C1 (Jarak)** Matriks Keputusan TOPSIS bersama C2 (Masa Jabatan), C3 (Masa Kerja), dan C4 (Wilayah):

| Rank | Alternatif PNS | Koordinat Domisili (`lat, lng`) | **C1: Jarak (km)** *(Benefit, 35%)* | C2: Masa Jabatan *(Benefit, 20%)* | C3: Masa Kerja *(Benefit, 20%)* | C4: Wilayah *(Cost, 25%)* | Nilai $V_i$ |
| :-: | :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| **#1** | PNS2 *(Ivan Rizky Pratama)* | `-6.664280, 108.532720` | **44,07** | 3,29 thn | 4,78 thn | 1 *(Luar Kab.)* | **0,7352** |
| **#2** | PNS1 *(Rizalludin)* | `-6.605909, 108.289121` | **31,18** | 3,29 thn | 4,78 thn | 2 *(Beda Kec.)* | **0,6041** |
| **#3** | PNS10 *(Ulfah Meidya R.)* | `-6.501412, 108.122852` | **29,33** | 1,08 thn | 20,85 thn | 2 *(Beda Kec.)* | **0,5745** |
| **#4** | PNS6 *(Kalil)* | `-6.372616, 108.383400` | **8,40** | 4,93 thn | 27,78 thn | 2 *(Beda Kec.)* | **0,4366** |
| **#5** | PNS8 *(Renne Aynu Qolby)* | `-6.331660, 108.106372` | **23,88** | 0,33 thn | 1,61 thn | 2 *(Beda Kec.)* | **0,4158** |
| **#6** | PNS5 *(Sri Titin Fujiatin)* | `-6.339244, 108.306836` | **2,16** | 4,93 thn | 28,78 thn | 2 *(Beda Kec.)* | **0,3927** |
| **#7** | PNS7 *(Kasari)* | `-6.322930, 108.323672` | **0,53** | 1,08 thn | 26,77 thn | 3 *(Satu Kec.)* | **0,2541** |
| **#8** | PNS4 *(Habibah AR)* | `-6.327238, 108.317756` | **0,52** | 0,33 thn | 18,94 thn | 3 *(Satu Kec.)* | **0,1820** |
| **#9** | PNS9 *(Taty Handarinih)* | `-6.322798, 108.316460` | **0,84** | 1,08 thn | 16,94 thn | 3 *(Satu Kec.)* | **0,1756** |
| **#10** | PNS3 *(Didiet Purwadi D.)* | `-6.331762, 108.318824` | **0,62** | 1,24 thn | 7,78 thn | 3 *(Satu Kec.)* | **0,1011** |

**Kesimpulan Mode 2:** `PNS2` memperoleh peringkat **#1** ($V_i = 0,7352$) karena memiliki beban jarak tempuh paling jauh (**44,07 km**) dan berdomisili di luar kabupaten (C4 = 1), sehingga paling diprioritaskan untuk rotasi/mutasi.

---

## 4. Ringkasan Peran OSRM pada Kedua Mode

| Aspek | Mode 1 (PNS $\rightarrow$ Unit Kerja) | Mode 2 (Unit Kerja $\rightarrow$ PNS) |
| :--- | :--- | :--- |
| **Titik Asal $\rightarrow$ Tujuan** | Domisili 1 PNS $\rightarrow$ seluruh Unit Kerja berformasi cocok | Domisili seluruh PNS di unit $\rightarrow$ 1 Kantor Unit Kerja |
| **Keluaran OSRM** | Jarak rute jalan (km) + garis rute di peta | Jarak rute jalan (km) + garis rute di peta |
| **Posisi di Matriks TOPSIS** | Kolom **C1 (Jarak)**, bobot **35%** | Kolom **C1 (Jarak)**, bobot **35%** |
| **Atribut C1** | **Cost** (makin dekat = makin diprioritaskan) | **Benefit** (makin jauh = makin diprioritaskan mutasi keluar) |
