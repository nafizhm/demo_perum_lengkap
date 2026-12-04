<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $id = DB::table('menu')->insertGetId([
                'title' => 'Dashboard', 'route_name' => 'laporan-dashboard.index',
                'kategori' => 'laporan', 'id_parent' => 0, 'urutan' => 0,
                'icon' => 'fa-chart-line', 'lihat' => 1, 'tambah' => 0, 'edit' => 0, 'hapus' => 0,
            ]);
            $source = DB::table('menu')->where('route_name', 'beranda.index')->value('id');
            foreach (DB::table('hak_akses')->where('id_menu', $source)->get() as $access) {
                DB::table('hak_akses')->insert([
                    'id_user' => $access->id_user, 'id_menu' => $id, 'lihat' => $access->lihat,
                    'beranda' => 0, 'tambah' => 0, 'edit' => 0, 'hapus' => 0,
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $ids = DB::table('menu')->where('route_name', 'laporan-dashboard.index')->pluck('id');
            DB::table('hak_akses')->whereIn('id_menu', $ids)->delete();
            DB::table('menu')->whereIn('id', $ids)->delete();
        });
    }
};
