<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $definitions = [
                ['Pengajuan Barang', 'pengajuan-barang.index', 'fa-file-signature', null, true],
                ['Barang Masuk', 'barang-masuk.index', 'fa-boxes-packing', null, true],
                ['Barang Keluar', 'barang-keluar.index', 'fa-truck-ramp-box', null, true],
                ['Gudang', 'material.gudang', 'fa-warehouse', null, false],
                ['Supplier', 'supplier.index', 'fa-truck', 'material.gudang', true],
                ['Satuan', 'satuan.index', 'fa-ruler-combined', 'material.gudang', true],
                ['Barang', 'barang.index', 'fa-box-open', 'material.gudang', true],
                ['Tukang', 'tukang.index', 'fa-helmet-safety', 'material.gudang', true],
                ['Jenis Proyek dan Pekerjaan', 'master-project.index', 'fa-list-check', 'material.gudang', true],
                ['Pengaturan Unit Proyek', 'setting-proyek.index', 'fa-house', 'material.gudang', true],
                ['Laporan', 'material.laporan', 'fa-chart-column', null, false],
                ['Pengeluaran Barang', 'pengeluaran-barang.index', 'fa-arrow-up-long', 'material.laporan', false],
                ['Pemasukan Barang', 'pemasukan-barang.index', 'fa-arrow-down-long', 'material.laporan', false],
                ['Pemakaian per Unit', 'pemakaian-per-unit.index', 'fa-house', 'material.laporan', false],
                ['Pemakaian per Proyek', 'pemakaian-per-proyek.index', 'fa-diagram-project', 'material.laporan', false],
                ['Rincian Stok Barang', 'stok-barang.index', 'fa-boxes-stacked', 'material.laporan', false],
            ];
            $ids = [];
            foreach ($definitions as $order => [$title, $route, $icon, $parent, $editable]) {
                $id = DB::table('menu')->insertGetId([
                    'id_parent' => $parent ? $ids[$parent] : 0,
                    'title' => $title, 'route_name' => $route, 'icon' => $icon,
                    'urutan' => $order + 1, 'kategori' => 'material', 'lihat' => 1,
                    'tambah' => (int) $editable, 'edit' => (int) $editable, 'hapus' => (int) $editable,
                ]);
                $ids[$route] = $id;

                // Transfer only permissions already held for the same local legacy menu.
                // No administrator defaults and no grants for users without legacy access.
                if (!Schema::hasTable('menu_proyek') || !Schema::hasTable('hak_akses_proyek')) {
                    continue;
                }
                $legacyMenu = DB::table('menu_proyek');
                if (in_array($route, ['material.gudang', 'material.laporan'], true)) {
                    $legacyMenu->where('title', $title)->where('url', '#');
                } else {
                    $legacyMenu->where('url', $route);
                }
                $legacyId = $legacyMenu->value('id');
                if (!$legacyId) {
                    continue;
                }
                $existing = DB::table('hak_akses_proyek')->where('id_menu', $legacyId)
                    ->whereIn('id_user', DB::table('users')->select('id'))->get();
                foreach ($existing as $legacy) {
                    $access = ['id_user' => $legacy->id_user, 'id_menu' => $id, 'beranda' => 0];
                    foreach (['lihat', 'tambah', 'edit', 'hapus'] as $key) {
                        $access[$key] = (int) (($key === 'lihat' || $editable) && $legacy->{$key});
                    }
                    DB::table('hak_akses')->insert($access);
                }
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $ids = DB::table('menu')->where('kategori', 'material')->pluck('id');
            DB::table('hak_akses')->whereIn('id_menu', $ids)->delete();
            DB::table('menu')->whereIn('id', $ids)->delete();
        });
    }
};
