<?php

use App\Http\Controllers\AsnController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FormasiJabatanController;
use App\Http\Controllers\KriteriaController;
use App\Http\Controllers\MasterJabatanController;
use App\Http\Controllers\MasterLokasiController;
use App\Http\Controllers\SimulasiMandiriController;
use App\Http\Controllers\SsoController;
use App\Http\Controllers\SwapMatchController;
use App\Http\Controllers\TopsisController;
use App\Http\Controllers\UnitKerjaController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerifikasiLokasiController;
use App\Http\Controllers\WilayahController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - SIMUTASI-GIS (Sistem Independen Standalone)
|--------------------------------------------------------------------------
*/

// =========================================================================
// 1. AUTENTIKASI MANDIRI (Guest Only)
// =========================================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

// Single Sign-On (SSO) Endpoint (Fallback / Backward-Compatibility)
Route::get('/auth/sso', [SsoController::class, 'handleSso'])->name('auth.sso');

// =========================================================================
// 2. MODUL TERPROTEKSI (Wajib Login - Authenticated Users)
// =========================================================================
Route::middleware('auth')->group(function () {
    // Logout
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Root Redirect
    Route::get('/', function () {
        if (auth()->check() && auth()->user()->isAsn()) {
            return redirect()->route('asn.simulasi-mandiri');
        }
        return redirect()->route('dashboard');
    });

    // Dashboard Peta Spasial GIS & Statistik (Khusus Admin BKPSDM)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Smart Swap Match (Tukar Guling Simetris Zero-ABK)
    Route::get('/swap-match', [SwapMatchController::class, 'index'])->name('swap-match.index');
    Route::post('/swap-match/ajukan', [SwapMatchController::class, 'ajukanSwap'])->name('swap-match.ajukan');

    // Simulasi Rekomendasi Penempatan Mandiri (Tahap 2 TOPSIS & OSRM)
    Route::get('/simulasi-mandiri', [SimulasiMandiriController::class, 'index'])->name('asn.simulasi-mandiri');
    Route::post('/simulasi-mandiri/ajukan', [SimulasiMandiriController::class, 'ajukan'])->name('asn.simulasi-mandiri.ajukan');

    // Proxy API Wilayah Administratif Indonesia (Wilayah.id)
    Route::prefix('api/wilayah')->name('api.wilayah.')->group(function () {
        Route::get('/provinces', [WilayahController::class, 'provinces'])->name('provinces');
        Route::get('/regencies/{code}', [WilayahController::class, 'regencies'])->name('regencies');
        Route::get('/districts/{code}', [WilayahController::class, 'districts'])->name('districts');
        Route::get('/villages/{code}', [WilayahController::class, 'villages'])->name('villages');
    });

    // Modul Data ASN
    Route::prefix('asn')->name('asn.')->group(function () {
        Route::get('/', [AsnController::class, 'index'])->name('index');

        // Manajemen ASN Khusus Role: Admin BKPSDM
        Route::middleware('role:admin')->group(function () {
            Route::get('/create', [AsnController::class, 'create'])->name('create');
            Route::post('/', [AsnController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [AsnController::class, 'edit'])->name('edit');
            Route::put('/{id}', [AsnController::class, 'update'])->name('update');
            Route::delete('/{id}', [AsnController::class, 'destroy'])->name('destroy');
        });

        Route::get('/{id}', [AsnController::class, 'show'])->name('show');
        
        // Pembaruan Titik Domisili (Admin atau ASN yang bersangkutan)
        Route::get('/{id}/edit-lokasi', [AsnController::class, 'editLokasi'])->name('edit-lokasi');
        Route::put('/{id}/update-lokasi', [AsnController::class, 'updateLokasi'])->name('update-lokasi');
    });

    // Akses Dokumen KTP Pengajuan Lokasi (Terproteksi RBAC: Admin atau PNS pemilik)
    Route::get('/verifikasi-lokasi/{id}/ktp', [VerifikasiLokasiController::class, 'showKtp'])->name('verifikasi-lokasi.ktp');

    // Modul Verifikasi & Approval Perubahan Pin Titik Lokasi (Khusus Role: Admin BKPSDM)
    Route::prefix('verifikasi-lokasi')->name('verifikasi-lokasi.')->middleware('role:admin')->group(function () {
        Route::get('/', [VerifikasiLokasiController::class, 'index'])->name('index');
        Route::post('/{id}/approve', [VerifikasiLokasiController::class, 'approve'])->name('approve');
        Route::post('/{id}/reject', [VerifikasiLokasiController::class, 'reject'])->name('reject');
    });

    // Modul Unit Kerja & Kuota Formasi
    Route::prefix('unit-kerja')->name('unit-kerja.')->group(function () {
        Route::get('/', [UnitKerjaController::class, 'index'])->name('index');
        
        // Manajemen Unit Kerja Khusus Role: Admin BKPSDM
        Route::middleware('role:admin')->group(function () {
            Route::get('/create', [UnitKerjaController::class, 'create'])->name('create');
            Route::post('/', [UnitKerjaController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [UnitKerjaController::class, 'edit'])->name('edit');
            Route::put('/{id}', [UnitKerjaController::class, 'update'])->name('update');
            Route::delete('/{id}', [UnitKerjaController::class, 'destroy'])->name('destroy');
        });
    });

    // Modul Master Formasi Jabatan & Tracing Riwayat ABK (Khusus Role: Admin BKPSDM)
    Route::prefix('formasi-jabatan')->name('formasi-jabatan.')->middleware('role:admin')->group(function () {
        Route::get('/', [FormasiJabatanController::class, 'index'])->name('index');
        Route::get('/create', [FormasiJabatanController::class, 'create'])->name('create');
        Route::post('/', [FormasiJabatanController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [FormasiJabatanController::class, 'edit'])->name('edit');
        Route::put('/{id}', [FormasiJabatanController::class, 'update'])->name('update');
        Route::delete('/{id}', [FormasiJabatanController::class, 'destroy'])->name('destroy');
    });

    // Modul Master Referensi Jabatan Standar ASN (Pelaksana & Fungsional)
    Route::prefix('master-jabatan')->name('master-jabatan.')->middleware('role:admin')->group(function () {
        Route::get('/', [MasterJabatanController::class, 'index'])->name('index');
        Route::get('/create', [MasterJabatanController::class, 'create'])->name('create');
        Route::post('/', [MasterJabatanController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [MasterJabatanController::class, 'edit'])->name('edit');
        Route::put('/{id}', [MasterJabatanController::class, 'update'])->name('update');
        Route::delete('/{id}', [MasterJabatanController::class, 'destroy'])->name('destroy');
    });

    // Modul Manajemen User & Hak Akses RBAC (Khusus Role: Admin BKPSDM)
    Route::prefix('users')->name('users.')->middleware('role:admin')->group(function () {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::get('/create', [UserController::class, 'create'])->name('create');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [UserController::class, 'edit'])->name('edit');
        Route::put('/{id}', [UserController::class, 'update'])->name('update');
        Route::delete('/{id}', [UserController::class, 'destroy'])->name('destroy');
    });

    // Modul Master Lokasi / Wilayah Spasial (Khusus Role: Admin BKPSDM)
    Route::prefix('master-lokasi')->name('master-lokasi.')->middleware('role:admin')->group(function () {
        Route::get('/', [MasterLokasiController::class, 'index'])->name('index');
        Route::get('/create', [MasterLokasiController::class, 'create'])->name('create');
        Route::post('/', [MasterLokasiController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [MasterLokasiController::class, 'edit'])->name('edit');
        Route::put('/{id}', [MasterLokasiController::class, 'update'])->name('update');
        Route::delete('/{id}', [MasterLokasiController::class, 'destroy'])->name('destroy');
    });

    // Modul Master Kriteria TOPSIS & Dynamic Weighting (Khusus Role: Admin BKPSDM)
    Route::prefix('master-kriteria')->name('master-kriteria.')->middleware('role:admin')->group(function () {
        Route::get('/', [KriteriaController::class, 'index'])->name('index');
        Route::post('/', [KriteriaController::class, 'store'])->name('store');
        Route::post('/aturan', [KriteriaController::class, 'updateAturan'])->name('update-aturan');
        Route::put('/{id}', [KriteriaController::class, 'update'])->name('update');
        Route::post('/bobot', [KriteriaController::class, 'updateBobot'])->name('update-bobot');
        Route::post('/{id}/toggle', [KriteriaController::class, 'toggle'])->name('toggle');
        Route::delete('/{id}', [KriteriaController::class, 'destroy'])->name('destroy');
    });

    // =====================================================================
    // 3. MODUL SPK TOPSIS (Khusus Role: Admin BKPSDM)
    // =====================================================================
    Route::prefix('topsis')->name('topsis.')->middleware('role:admin')->group(function () {
        Route::get('/', [TopsisController::class, 'index'])->name('index');
        Route::get('/pns-to-dinas', [TopsisController::class, 'pnsToDinas'])->name('pns-to-dinas');
        Route::get('/dinas-to-pns', [TopsisController::class, 'dinasToPns'])->name('dinas-to-pns');
        Route::post('/simpan', [TopsisController::class, 'simpanRekomendasi'])->name('simpan');
        Route::post('/simpan-riwayat', [TopsisController::class, 'simpanRiwayatTopsis'])->name('simpan-riwayat');
        Route::get('/riwayat-laporan/{id}/pdf', [TopsisController::class, 'exportLaporanPdf'])->name('laporan.pdf');
        Route::get('/riwayat-laporan/{id}/excel', [TopsisController::class, 'exportLaporanExcel'])->name('laporan.excel');
        Route::delete('/riwayat-laporan/{id}', [TopsisController::class, 'destroyRiwayatTopsis'])->name('laporan.destroy');
        Route::get('/riwayat', [TopsisController::class, 'riwayat'])->name('riwayat');
        Route::post('/riwayat/{id}/approve', [TopsisController::class, 'approveUsulan'])->name('approve');
        Route::post('/riwayat/{id}/reject', [TopsisController::class, 'rejectUsulan'])->name('reject');
    });
});
