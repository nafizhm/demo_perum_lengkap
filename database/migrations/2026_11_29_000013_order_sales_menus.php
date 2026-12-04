<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $routes = [
                'beranda.index', 'siteplan-penjualan.index',
                'pengajuan-hold.index', 'sppr.index', 'wawancara.index',
                'pengajuan-berkas.index', 'acc-bank.index', 'akad.index',
                'pindah-unit.index', 'ganti-nama.index',
            ];
            DB::table('menu')->where('kategori', 'penjualan')->whereNotIn('route_name', $routes)
                ->update(['urutan' => DB::raw('1000 + urutan')]);
            foreach ($routes as $index => $route) {
                DB::table('menu')->where('kategori', 'penjualan')->where('route_name', $route)
                    ->update(['urutan' => ($index + 1) * 10, 'id_parent' => 0]);
            }
        });
    }

    public function down(): void
    {
        // Urutan dapat disesuaikan melalui Manajemen Menu.
    }
};
