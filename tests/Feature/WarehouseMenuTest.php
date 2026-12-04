<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\Support\MaterialTestCase;

class WarehouseMenuTest extends MaterialTestCase
{
    public function test_warehouse_children_become_root_menus_with_existing_permissions(): void
    {
        (require database_path('migrations/2026_12_02_000002_move_material_project_and_report_menus.php'))->up();
        $permissions = DB::table('hak_akses')->orderBy('id')->get()->toJson();
        $migration = require database_path('migrations/2026_12_02_000003_promote_warehouse_submenus.php');
        $migration->up();

        foreach (['supplier.index', 'satuan.index', 'barang.index'] as $route) {
            $this->assertDatabaseHas('menu', ['route_name' => $route, 'kategori' => 'material', 'id_parent' => 0]);
            $this->get(route($route))->assertOk()->assertSessionHas('active_module', 'material');
        }
        $response = $this->get(route('material-dashboard.index'))->assertOk()->assertDontSee('<p>Gudang', false);
        foreach (['supplier.index', 'satuan.index', 'barang.index'] as $route) {
            $response->assertSee('href="'.route($route).'"', false);
        }
        $this->assertDatabaseHas('menu', ['route_name' => 'tukang.index', 'kategori' => 'proyek', 'id_parent' => 0]);
        $this->assertSame($permissions, DB::table('hak_akses')->orderBy('id')->get()->toJson());

        $migration->down();
        $warehouseId = DB::table('menu')->where('route_name', 'material.gudang')->value('id');
        $this->assertDatabaseHas('menu', ['route_name' => 'supplier.index', 'id_parent' => $warehouseId]);
    }
}
