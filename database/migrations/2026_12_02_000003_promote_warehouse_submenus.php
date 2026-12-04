<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $warehouseIds = DB::table('menu')->where('route_name', 'material.gudang')->pluck('id');
            DB::table('menu')->where('kategori', 'material')->whereIn('id_parent', $warehouseIds)
                ->update(['id_parent' => 0]);
            // The empty, non-routable group is automatically hidden by the sidebar.
            // Keep its record and permissions so rollback can restore the hierarchy.
        });
    }

    public function down(): void
    {
        $warehouseId = DB::table('menu')->where('route_name', 'material.gudang')->value('id');
        if ($warehouseId) {
            DB::table('menu')->where('kategori', 'material')->where('id_parent', 0)
                ->whereIn('route_name', ['supplier.index', 'satuan.index', 'barang.index'])
                ->update(['id_parent' => $warehouseId]);
        }
    }
};
