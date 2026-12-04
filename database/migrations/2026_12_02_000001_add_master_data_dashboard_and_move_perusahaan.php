<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $stockOrder = DB::table('menu')->where('route_name', 'kavling.index')->value('urutan') ?? 0;
            DB::table('menu')->where('kategori', 'master_data')->where('urutan', '>', $stockOrder)->increment('urutan');
            DB::table('menu')->where('route_name', 'perusahaan.index')->update([
                'kategori' => 'master_data', 'id_parent' => 0, 'urutan' => $stockOrder + 1,
            ]);

            $firstOrder = DB::table('menu')->where('kategori', 'master_data')->min('urutan') ?? 0;
            $id = DB::table('menu')->insertGetId([
                'id_parent' => 0, 'title' => 'Dashboard', 'route_name' => 'master-data-dashboard.index',
                'icon' => 'fa-chart-simple', 'urutan' => $firstOrder - 1, 'kategori' => 'master_data',
                'lihat' => 1, 'tambah' => 0, 'edit' => 0, 'hapus' => 0,
            ]);
            $users = DB::table('hak_akses')->where('lihat', 1)
                ->whereIn('id_menu', DB::table('menu')->where('kategori', 'master_data')->select('id'))
                ->distinct()->pluck('id_user');
            foreach ($users as $userId) {
                DB::table('hak_akses')->insert([
                    'id_user' => $userId, 'id_menu' => $id, 'lihat' => 1,
                    'beranda' => 0, 'tambah' => 0, 'edit' => 0, 'hapus' => 0,
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $ids = DB::table('menu')->where('route_name', 'master-data-dashboard.index')->pluck('id');
            DB::table('hak_akses')->whereIn('id_menu', $ids)->delete();
            DB::table('menu')->whereIn('id', $ids)->delete();
            DB::table('menu')->where('route_name', 'perusahaan.index')->update(['kategori' => 'pengaturan', 'id_parent' => 0]);
        });
    }
};
