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
                ['Siteplan Pembangunan', 'siteplan.index', 'fa-map', null, false],
                ['Monitoring Pembangunan', 'monitoring-pembangunan.index', 'fa-clipboard-list', null, false],
                ['Monitoring Jasa', 'pembayaran-jasa.index', 'fa-hand-holding-dollar', null, true],
                ['Pembayaran Tukang', 'pembayaran-tukang.index', 'fa-money-check-dollar', null, true],
                ['Pengaturan Proyek', 'pengaturan', 'fa-sliders', null, false],
                ['Tukang', 'tukang.index', 'fa-helmet-safety', 'pengaturan', true],
                ['Master Proyek', 'master-project.index', 'fa-diagram-project', 'pengaturan', true],
                ['Pengaturan Unit Proyek', 'setting-proyek.index', 'fa-house', 'pengaturan', true],
            ];
            $ids = [];
            foreach ($definitions as $order => [$title, $route, $icon, $parent, $editable]) {
                $id = DB::table('menu')->insertGetId([
                    'id_parent' => $parent ? $ids[$parent] : 0,
                    'title' => $title, 'route_name' => 'proyek.' . $route, 'icon' => $icon,
                    'urutan' => $order + 1, 'kategori' => 'proyek', 'lihat' => 1,
                    'tambah' => (int) $editable, 'edit' => (int) $editable, 'hapus' => (int) $editable,
                ]);
                $ids[$route] = $id;

                // Preserve only permissions already held for these local legacy project menus.
                if (!Schema::hasTable('menu_proyek') || !Schema::hasTable('hak_akses_proyek')) {
                    continue;
                }
                $legacy = DB::table('menu_proyek');
                $route === 'pengaturan' ? $legacy->where('title', 'Pengaturan')->where('url', '#') : $legacy->where('url', $route);
                $legacyId = $legacy->value('id');
                if (!$legacyId) {
                    continue;
                }
                $permissions = DB::table('hak_akses_proyek')->where('id_menu', $legacyId)
                    ->whereIn('id_user', DB::table('users')->select('id'))->get();
                foreach ($permissions as $permission) {
                    $access = ['id_user' => $permission->id_user, 'id_menu' => $id, 'beranda' => 0];
                    foreach (['lihat', 'tambah', 'edit', 'hapus'] as $key) {
                        $access[$key] = (int) (($key === 'lihat' || $editable) && $permission->{$key});
                    }
                    DB::table('hak_akses')->insert($access);
                }
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            $ids = DB::table('menu')->where('kategori', 'proyek')->where('route_name', 'like', 'proyek.%')->pluck('id');
            DB::table('hak_akses')->whereIn('id_menu', $ids)->delete();
            DB::table('menu')->whereIn('id', $ids)->delete();
        });
    }
};
