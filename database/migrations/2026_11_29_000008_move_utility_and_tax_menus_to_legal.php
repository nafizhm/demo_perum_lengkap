<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->whereIn('route_name', ['listrik-air.index', 'bphtb-ssp.index'])
            ->update(['kategori' => 'legalitas', 'id_parent' => 0]);
    }

    public function down(): void
    {
        DB::table('menu')->whereIn('route_name', ['listrik-air.index', 'bphtb-ssp.index'])
            ->update(['kategori' => 'penjualan', 'id_parent' => 0]);
    }
};
