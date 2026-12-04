<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $order = (int) DB::table('menu')->where('kategori', 'keuangan')->min('urutan');
            $id = DB::table('menu')->insertGetId([
                'id_parent' => 0, 'title' => 'Dashboard', 'route_name' => 'keuangan-dashboard.index',
                'icon' => 'fa-chart-simple', 'urutan' => $order - 1, 'kategori' => 'keuangan',
                'lihat' => 1, 'tambah' => 0, 'edit' => 0, 'hapus' => 0,
            ]);
            $users = DB::table('hak_akses')->where('lihat', 1)
                ->whereIn('id_menu', DB::table('menu')->where('kategori', 'keuangan')->select('id'))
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
            $ids = DB::table('menu')->where('route_name', 'keuangan-dashboard.index')->pluck('id');
            DB::table('hak_akses')->whereIn('id_menu', $ids)->delete();
            DB::table('menu')->whereIn('id', $ids)->delete();
        });
    }
};
