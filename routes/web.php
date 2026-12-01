<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KartuStokController;
use App\Http\Controllers\Master;
use App\Http\Controllers\MutasiController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\ObatKeluarController;
use App\Http\Controllers\ObatMasukController;
use App\Http\Controllers\OpnameController;
use App\Http\Controllers\SimrsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', DashboardController::class)
        ->middleware('akses:lihat_dashboard')->name('dashboard');

    // ===== Obat Masuk (3.2.1) =====
    Route::middleware('akses:obat_masuk')->prefix('obat-masuk')->name('obat-masuk.')->controller(ObatMasukController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('baru', 'create')->name('create');
        Route::post('scan', 'scan')->name('scan');
        Route::post('rak', 'rak')->name('rak');
        Route::post('/', 'store')->name('store');
        Route::get('{penerimaan}', 'show')->name('show');
        Route::get('{penerimaan}/label', 'label')->name('label');
    });

    // ===== Obat Keluar (3.2.2) =====
    Route::middleware('akses:obat_keluar')->prefix('obat-keluar')->name('obat-keluar.')->controller(ObatKeluarController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('baru', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{permintaan}', 'show')->name('show');
        Route::post('{permintaan}/scan', 'scan')->name('scan');
        Route::post('{permintaan}/pengecualian', 'pengecualian')->name('pengecualian');
    });

    // ===== Mutasi antargudang (3.2.3) =====
    Route::middleware('akses:ajukan_mutasi,setujui_mutasi')->prefix('mutasi')->name('mutasi.')->controller(MutasiController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('baru', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('{mutasi}', 'show')->name('show');
        Route::post('{mutasi}/setujui', 'setujui')->name('setujui');
        Route::post('{mutasi}/tolak', 'tolak')->name('tolak');
        Route::post('{mutasi}/scan-kirim', 'scanKirim')->name('scan-kirim');
        Route::post('{mutasi}/kirim', 'kirim')->name('kirim');
        Route::post('{mutasi}/terima', 'terima')->name('terima');
    });

    // ===== Stock opname (3.2.4) =====
    Route::middleware('akses:stok_opname')->prefix('stok-opname')->name('opname.')->controller(OpnameController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{lokasi}', 'show')->name('show');
        Route::post('{lokasi}/tambah', 'tambah')->name('tambah');
        Route::post('{lokasi}', 'store')->name('store');
    });

    Route::get('label/stok', [LabelController::class, 'stok'])->name('label.stok')
        ->middleware('akses:obat_keluar,stok_opname,ajukan_mutasi,setujui_mutasi,kelola_master');

    // ===== Master data =====
    Route::prefix('master')->name('master.')->group(function () {
        Route::middleware('akses:kelola_master')->group(function () {
            Route::get('obat/barcode-uji', [Master\ObatController::class, 'barcodeUji'])->name('obat.barcode-uji');
            Route::resource('obat', Master\ObatController::class)->except(['show', 'destroy']);
            Route::get('gudang/{gudang}/label', [Master\GudangController::class, 'label'])->name('gudang.label');
            Route::post('gudang/{gudang}/rak', [Master\GudangController::class, 'storeRak'])->name('gudang.rak.store');
            Route::resource('gudang', Master\GudangController::class)->only(['index', 'store', 'show']);
            Route::resource('supplier', Master\SupplierController::class)->only(['index', 'store', 'update']);
        });
        Route::middleware('akses:kelola_harga')->group(function () {
            Route::get('harga', [Master\HargaController::class, 'index'])->name('harga.index');
            Route::get('harga/{obat}', [Master\HargaController::class, 'show'])->name('harga.show');
            Route::post('harga/{obat}', [Master\HargaController::class, 'store'])->name('harga.store');
        });
        Route::resource('pengguna', Master\PenggunaController::class)->except(['show', 'destroy'])
            ->parameters(['pengguna' => 'pengguna'])->middleware('akses:kelola_pengguna');
    });

    Route::get('kartu-stok', [KartuStokController::class, 'index'])->name('kartu-stok.index')
        ->middleware('akses:lihat_kartu_stok');
    Route::get('audit-trail', [AuditController::class, 'index'])->name('audit.index')
        ->middleware('akses:lihat_audit_trail');
    Route::middleware('akses:lihat_laporan_nilai')->group(function () {
        Route::get('laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('laporan/{jenis}.csv', [LaporanController::class, 'csv'])->name('laporan.csv')->whereIn('jenis', ['nilai', 'pemakaian']);
    });

    Route::get('integrasi-simrs', [SimrsController::class, 'index'])->name('simrs.index')
        ->middleware('akses:konfigurasi_simrs');
});
