<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('menu', fn (Blueprint $table) => $table->string('kategori', 30)->default('penjualan'));
        foreach (DB::table('menu')->get() as $menu) {
            $category = match (strtolower($menu->title)) {
                'keuangan' => 'keuangan',
                'proyek' => 'proyek',
                'master', 'master data', 'data master' => 'master_data',
                'pengaturan', 'pengaturan sistem' => 'pengaturan',
                default => null,
            };
            if ($category) {
                DB::table('menu')->where('id', $menu->id)->orWhere('id_parent', $menu->id)->update(['kategori' => $category]);
            }
        }
        $parent = DB::table('menu')->where('title', 'Pengaturan')->first();
        if (! $parent) {
            throw new RuntimeException('Menu Pengaturan tidak ditemukan.');
        }
        $id = DB::table('menu')->insertGetId([
            'id_parent' => $parent->id, 'title' => 'Manajemen Menu',
            'route_name' => 'manajemen-menu.index', 'icon' => 'fa-sitemap',
            'urutan' => (int) DB::table('menu')->where('id_parent', $parent->id)->max('urutan') + 1,
            'kategori' => 'pengaturan', 'lihat' => 1, 'tambah' => 0, 'edit' => 1, 'hapus' => 0,
        ]);
        $accessMenu = DB::table('menu')->where('route_name', 'hak-akses.index')->value('id');
        foreach (DB::table('hak_akses')->where('id_menu', $accessMenu)->where('lihat', 1)->get() as $access) {
            DB::table('hak_akses')->insert([
                'id_user' => $access->id_user, 'id_menu' => $id, 'lihat' => 1,
                'edit' => $access->edit, 'tambah' => 0, 'hapus' => 0, 'beranda' => 0,
            ]);
        }
    }

    public function down(): void
    {
        $ids = DB::table('menu')->where('route_name', 'manajemen-menu.index')->pluck('id');
        DB::table('hak_akses')->whereIn('id_menu', $ids)->delete();
        DB::table('menu')->whereIn('id', $ids)->delete();
        Schema::table('menu', fn (Blueprint $table) => $table->dropColumn('kategori'));
    }
};
