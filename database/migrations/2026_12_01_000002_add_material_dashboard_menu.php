<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $id = DB::table('menu')->insertGetId([
                'id_parent' => 0, 'title' => 'Dashboard', 'route_name' => 'material-dashboard.index',
                'icon' => 'fa-chart-simple', 'urutan' => 0, 'kategori' => 'material',
                'lihat' => 1, 'tambah' => 0, 'edit' => 0, 'hapus' => 0,
            ]);

            // Preserve existing local warehouse dashboard viewing permissions only.
            if (!Schema::hasTable('menu_proyek') || !Schema::hasTable('hak_akses_proyek')) {
                return;
            }
            $legacyId = DB::table('menu_proyek')->where('url', 'dashboard')->value('id');
            if (!$legacyId) {
                return;
            }
            $permissions = DB::table('hak_akses_proyek')->where('id_menu', $legacyId)
                ->whereIn('id_user', DB::table('users')->select('id'))->get();
            foreach ($permissions as $permission) {
                DB::table('hak_akses')->insert([
                    'id_user' => $permission->id_user, 'id_menu' => $id, 'lihat' => (int) $permission->lihat,
                    'beranda' => 0, 'tambah' => 0, 'edit' => 0, 'hapus' => 0,
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $ids = DB::table('menu')->where('route_name', 'material-dashboard.index')->pluck('id');
            DB::table('hak_akses')->whereIn('id_menu', $ids)->delete();
            DB::table('menu')->whereIn('id', $ids)->delete();
        });
    }
};
