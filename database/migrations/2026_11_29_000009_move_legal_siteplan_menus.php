<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $routes = [
        'siteplan-listrik.index',
        'siteplan-air.index',
        'balik-nama.index',
        'st-balik-nama.index',
    ];

    public function up(): void
    {
        DB::table('menu')->whereIn('route_name', $this->routes)
            ->update(['kategori' => 'legalitas', 'id_parent' => 0]);
    }

    public function down(): void
    {
        DB::table('menu')->whereIn('route_name', $this->routes)
            ->update(['kategori' => 'penjualan', 'id_parent' => 0]);
    }
};
