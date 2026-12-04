<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('menu')->where('route_name', 'retensi.index')
                ->update(['kategori' => 'keuangan', 'id_parent' => 0]);
            DB::table('menu')->where('route_name', 'perusahaan.index')
                ->update(['kategori' => 'pengaturan', 'id_parent' => 0]);
            DB::table('menu')->where('route_name', 'kavling.index')->update(['title' => 'Stok Unit']);
            DB::table('menu')->where('route_name', 'marketing-offline.index')->update(['title' => 'Marketing']);
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            DB::table('menu')->whereIn('route_name', ['retensi.index', 'perusahaan.index'])
                ->update(['kategori' => 'master_data', 'id_parent' => 0]);
            DB::table('menu')->where('route_name', 'kavling.index')->update(['title' => 'Kavling']);
            DB::table('menu')->where('route_name', 'marketing-offline.index')->update(['title' => 'Tim Pemasaran']);
        });
    }
};
