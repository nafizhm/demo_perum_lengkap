<?php

use App\Http\Controllers\Material as Material;
use App\Http\Controllers\Material\Laporan as Reports;
use App\Http\Middleware\MaterialAccess;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', MaterialAccess::class])->prefix('admin/material')->group(function () {
    Route::get('dashboard', [Material\DashboardController::class, 'index'])->name('material-dashboard.index');
    Route::get('pengajuan-barang/{pengajuan_barang}/detail', [Material\PengajuanBarangController::class, 'detail'])->name('pengajuan-barang.detail');
    Route::put('pengajuan-barang/{pengajuan_barang}/approve', [Material\PengajuanBarangController::class, 'approve'])->name('pengajuan-barang.approve');
    Route::resource('pengajuan-barang', Material\PengajuanBarangController::class);
    Route::get('barang-masuk/{barang_masuk}/nota', [Material\BarangMasukController::class, 'nota'])->name('barang-masuk.nota');
    Route::get('barang-masuk/{barang_masuk}/payment-info', [Material\BarangMasukController::class, 'paymentInfo'])->name('barang-masuk.payment-info');
    Route::post('barang-masuk/{barang_masuk}/payment', [Material\BarangMasukController::class, 'storePayment'])->name('barang-masuk.payment.store');
    Route::post('barang-masuk/validasi-jumlah', [Material\BarangMasukController::class, 'validateJumlah'])->name('barang-masuk.validate-jumlah');
    Route::resource('barang-masuk', Material\BarangMasukController::class);
    Route::get('barang-keluar/unit-by-lokasi/{id}', [Material\BarangKeluarController::class, 'getUnitsByLokasi'])->name('barang-keluar.unit-by-lokasi');
    Route::get('barang-keluar/pekerjaan-by-project/{id}', [Material\BarangKeluarController::class, 'getPekerjaanByProject'])->name('barang-keluar.pekerjaan-by-project');
    Route::get('barang-keluar/{barang_keluar}/nota', [Material\BarangKeluarController::class, 'nota'])->name('barang-keluar.nota');
    Route::resource('barang-keluar', Material\BarangKeluarController::class);

    Route::prefix('gudang')->group(function () {
        Route::get('barang/{barang}/history', [Material\BarangController::class, 'history'])->name('barang.history');
        Route::resource('barang', Material\BarangController::class)->except(['create', 'show']);
        Route::resource('supplier', Material\SupplierController::class)->except(['create', 'show']);
        Route::resource('satuan', Material\SatuanController::class)->except(['create', 'show']);
        Route::resource('tukang', Material\TukangController::class)->except(['create', 'show']);
        Route::get('setting-proyek/units-by-lokasi/{id}', [Material\SettingProyekController::class, 'getUnitsByLokasi'])->name('setting-proyek.units-by-lokasi');
        Route::resource('setting-proyek', Material\SettingProyekController::class)->except(['create', 'show']);
        Route::get('master-project/{master_project}/pekerjaan', [Material\MasterProjectController::class, 'pekerjaanIndex'])->name('master-project.pekerjaan.index');
        Route::post('master-project/{master_project}/pekerjaan', [Material\MasterProjectController::class, 'storePekerjaan'])->name('master-project.pekerjaan.store');
        Route::get('master-project/pekerjaan/{pekerjaan}/edit', [Material\MasterProjectController::class, 'editPekerjaan'])->name('master-project.pekerjaan.edit');
        Route::put('master-project/pekerjaan/{pekerjaan}', [Material\MasterProjectController::class, 'updatePekerjaan'])->name('master-project.pekerjaan.update');
        Route::delete('master-project/pekerjaan/{pekerjaan}', [Material\MasterProjectController::class, 'destroyPekerjaan'])->name('master-project.pekerjaan.destroy');
        Route::get('master-project/pekerjaan/{pekerjaan}/material', [Material\MasterProjectController::class, 'material'])->name('master-project.material');
        Route::put('master-project/pekerjaan/{pekerjaan}/material', [Material\MasterProjectController::class, 'updateMaterial'])->name('master-project.material.update');
        Route::resource('master-project', Material\MasterProjectController::class)->except(['create', 'show']);
    });

    Route::prefix('laporan')->group(function () {
        foreach ([
            'pemasukan-barang' => Reports\PemasukanBarangController::class,
            'pengeluaran-barang' => Reports\PengeluaranBarangController::class,
            'pemakaian-per-unit' => Reports\PemakaianPerUnitController::class,
            'pemakaian-per-proyek' => Reports\PemakaianPerProyekController::class,
            'stok-barang' => Reports\StokBarangController::class,
        ] as $uri => $controller) {
            Route::get($uri, [$controller, 'index'])->name($uri . '.index');
            Route::get($uri . '/data', [$controller, 'data'])->name($uri . '.data');
            Route::get($uri . '/export/{tipe}', [$controller, 'export'])->name($uri . '.export');
        }
        Route::get('get-units', [Reports\PemakaianPerUnitController::class, 'getUnitsByLokasi'])->name('laporan.get-units');
    });
});
