<?php

use App\Http\Middleware\ProyekAccess;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Proyek\SiteplanController;
use App\Http\Controllers\Proyek\MonitoringPembangunanController;
use App\Http\Controllers\Proyek\PembayaranJasaController;
use App\Http\Controllers\Proyek\PembayaranTukangController;
use App\Http\Controllers\Proyek\TukangController;
use App\Http\Controllers\Proyek\MasterProjectController;
use App\Http\Controllers\Proyek\SettingProyekController;

Route::middleware('auth')->get('admin/modul/proyek', [\App\Http\Controllers\ModulController::class, 'proyek'])->name('modul.proyek');

Route::middleware(['auth', ProyekAccess::class])->prefix('admin/proyek')->name('proyek.')->group(function () {
    Route::resource('siteplan', SiteplanController::class)->only(['index', 'show']);
    Route::get('siteplan/cetak/pdf/{id_lokasi}', [SiteplanController::class, 'cetakPDF'])->name('siteplan.cetak.pdf');
    Route::get('siteplan/cetak/jpg/{id_lokasi}', [SiteplanController::class, 'cetakJPG'])->name('siteplan.cetak.jpg');
    Route::get('monitoring-pembangunan', [MonitoringPembangunanController::class, 'index'])->name('monitoring-pembangunan.index');
    Route::get('monitoring-pembangunan/{id}/detail', [MonitoringPembangunanController::class, 'detail'])->name('monitoring-pembangunan.detail');
    Route::get('monitoring-pembangunan/non-unit/{id}/detail', [MonitoringPembangunanController::class, 'detailNonUnit'])->name('monitoring-pembangunan.non-unit.detail');
    Route::get('pembayaran-jasa', [PembayaranJasaController::class, 'index'])->name('pembayaran-jasa.index');
    Route::get('pembayaran-jasa/setting/{setting}', [PembayaranJasaController::class, 'showSetting'])->name('pembayaran-jasa.show-setting');
    Route::get('pembayaran-jasa/setting/{setting}/services', [PembayaranJasaController::class, 'services'])->name('pembayaran-jasa.services');
    Route::get('pembayaran-jasa/setting/{setting}/summary', [PembayaranJasaController::class, 'summary'])->name('pembayaran-jasa.summary');
    Route::get('pembayaran-jasa/setting/{setting}/history', [PembayaranJasaController::class, 'history'])->name('pembayaran-jasa.history');
    Route::get('pembayaran-jasa/setting/{setting}/service/{detail}/summary', [PembayaranJasaController::class, 'serviceSummary'])->name('pembayaran-jasa.service-summary');
    Route::get('pembayaran-jasa/setting/{setting}/service/{detail}/history', [PembayaranJasaController::class, 'serviceHistory'])->name('pembayaran-jasa.service-history');
    Route::get('pembayaran-jasa/{pembayaran_jasa}/edit', [PembayaranJasaController::class, 'edit'])->name('pembayaran-jasa.edit');
    Route::post('pembayaran-jasa', [PembayaranJasaController::class, 'store'])->name('pembayaran-jasa.store');
    Route::put('pembayaran-jasa/{pembayaran_jasa}', [PembayaranJasaController::class, 'update'])->name('pembayaran-jasa.update');
    Route::delete('pembayaran-jasa/{pembayaran_jasa}', [PembayaranJasaController::class, 'destroy'])->name('pembayaran-jasa.destroy');
    Route::get('pembayaran-jasa/{pembayaran_jasa}/nota', [PembayaranJasaController::class, 'nota'])->name('pembayaran-jasa.nota');
    Route::post('pembayaran-jasa/setting/{setting}/custom-service', [PembayaranJasaController::class, 'storeCustomService'])->name('pembayaran-jasa.custom-service.store');
    Route::put('pembayaran-jasa/custom-service/{custom}', [PembayaranJasaController::class, 'updateCustomService'])->name('pembayaran-jasa.custom-service.update');
    Route::delete('pembayaran-jasa/custom-service/{custom}', [PembayaranJasaController::class, 'destroyCustomService'])->name('pembayaran-jasa.custom-service.destroy');
    Route::resource('pembayaran-tukang', PembayaranTukangController::class)->except(['create', 'show']);
    Route::get('pembayaran-tukang/{pembayaran_tukang}/nota', [PembayaranTukangController::class, 'nota'])->name('pembayaran-tukang.nota');
    Route::resource('pengaturan/tukang', TukangController::class)->except(['create', 'show']);
    Route::get('pengaturan/setting-proyek/units-by-lokasi/{id}', [SettingProyekController::class, 'getUnitsByLokasi'])->name('setting-proyek.units-by-lokasi');
    Route::resource('pengaturan/setting-proyek', SettingProyekController::class)->except(['create', 'show']);
    Route::get('pengaturan/master-project/{master_project}/pekerjaan', [MasterProjectController::class, 'pekerjaanIndex'])->name('master-project.pekerjaan.index');
    Route::post('pengaturan/master-project/{master_project}/pekerjaan', [MasterProjectController::class, 'storePekerjaan'])->name('master-project.pekerjaan.store');
    Route::get('pengaturan/master-project/pekerjaan/{pekerjaan}/edit', [MasterProjectController::class, 'editPekerjaan'])->name('master-project.pekerjaan.edit');
    Route::put('pengaturan/master-project/pekerjaan/{pekerjaan}', [MasterProjectController::class, 'updatePekerjaan'])->name('master-project.pekerjaan.update');
    Route::delete('pengaturan/master-project/pekerjaan/{pekerjaan}', [MasterProjectController::class, 'destroyPekerjaan'])->name('master-project.pekerjaan.destroy');
    Route::get('pengaturan/master-project/pekerjaan/{pekerjaan}/material', [MasterProjectController::class, 'material'])->name('master-project.material');
    Route::put('pengaturan/master-project/pekerjaan/{pekerjaan}/material', [MasterProjectController::class, 'updateMaterial'])->name('master-project.material.update');
    Route::get('pengaturan/master-project/pekerjaan/{pekerjaan}/jasa', [MasterProjectController::class, 'jasa'])->name('master-project.jasa');
    Route::put('pengaturan/master-project/pekerjaan/{pekerjaan}/jasa', [MasterProjectController::class, 'updateJasa'])->name('master-project.jasa.update');
    Route::resource('pengaturan/master-project', MasterProjectController::class)->except(['create', 'show']);
});
