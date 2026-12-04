<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PROJECT_ROUTES = ['tukang.index', 'master-project.index', 'setting-proyek.index'];
    private const REPORT_ROUTES = [
        'material.laporan', 'pengeluaran-barang.index', 'pemasukan-barang.index',
        'pemakaian-per-unit.index', 'pemakaian-per-proyek.index', 'stok-barang.index',
    ];

    public function up(): void
    {
        DB::transaction(function () {
            $order = (int) DB::table('menu')->where('kategori', 'proyek')->max('urutan');
            foreach (self::PROJECT_ROUTES as $route) {
                DB::table('menu')->where('route_name', $route)->update([
                    'kategori' => 'proyek', 'id_parent' => 0, 'urutan' => ++$order,
                ]);
            }

            $order = (int) DB::table('menu')->where('kategori', 'laporan')->max('urutan');
            DB::table('menu')->where('route_name', 'material.laporan')->update([
                'kategori' => 'laporan', 'id_parent' => 0, 'urutan' => $order + 1,
            ]);
            DB::table('menu')->whereIn('route_name', array_slice(self::REPORT_ROUTES, 1))
                ->update(['kategori' => 'laporan']);
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $warehouseId = DB::table('menu')->where('route_name', 'material.gudang')->value('id') ?? 0;
            foreach (self::PROJECT_ROUTES as $index => $route) {
                DB::table('menu')->where('route_name', $route)->update([
                    'kategori' => 'material', 'id_parent' => $warehouseId, 'urutan' => 8 + $index,
                ]);
            }
            DB::table('menu')->whereIn('route_name', self::REPORT_ROUTES)->update(['kategori' => 'material']);
            DB::table('menu')->where('route_name', 'material.laporan')->update(['id_parent' => 0, 'urutan' => 11]);
        });
    }
};
