<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\Support\MaterialTestCase;

class MaterialMenuMoveTest extends MaterialTestCase
{
    public function test_moved_menus_keep_permissions_and_open_in_the_destination_module(): void
    {
        $permissions = DB::table('hak_akses')->orderBy('id')->get()->toJson();
        $migration = require database_path('migrations/2026_12_02_000002_move_material_project_and_report_menus.php');
        $migration->up();

        foreach (['tukang.index', 'master-project.index', 'setting-proyek.index'] as $route) {
            $this->assertDatabaseHas('menu', ['route_name' => $route, 'kategori' => 'proyek', 'id_parent' => 0]);
            $this->get(route($route))->assertOk()->assertSessionHas('active_module', 'proyek');
        }
        foreach (['pengeluaran-barang.index', 'pemasukan-barang.index', 'pemakaian-per-unit.index', 'pemakaian-per-proyek.index', 'stok-barang.index'] as $route) {
            $this->assertDatabaseHas('menu', ['route_name' => $route, 'kategori' => 'laporan']);
            $this->get(route($route))->assertOk()->assertSessionHas('active_module', 'laporan');
        }
        $this->get(route('pengajuan-barang.index'))->assertOk()
            ->assertDontSee('href="'.route('tukang.index').'"', false)
            ->assertDontSee('href="'.route('stok-barang.index').'"', false);
        $this->getJson(route('laporan.get-units', ['id_lokasi' => 10]))->assertOk()->assertSessionHas('active_module', 'laporan');
        $this->assertSame($permissions, DB::table('hak_akses')->orderBy('id')->get()->toJson());
        DB::table('hak_akses')->update(['lihat' => 0]);
        $this->get(route('tukang.index'))->assertForbidden();
        $this->getJson(route('stok-barang.data'))->assertForbidden();

        $migration->down();
        $this->assertDatabaseHas('menu', ['route_name' => 'tukang.index', 'kategori' => 'material']);
        $this->assertDatabaseHas('menu', ['route_name' => 'material.laporan', 'kategori' => 'material']);
    }
}
