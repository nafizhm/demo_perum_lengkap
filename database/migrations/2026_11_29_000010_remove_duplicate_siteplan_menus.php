<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $ids = DB::table('menu')->whereIn('route_name', [
                'siteplan-listrik.index', 'siteplan-air.index',
                'balik-nama.index', 'st-balik-nama.index',
            ])->pluck('id');

            DB::table('menu')->whereIn('id_parent', $ids)->update(['id_parent' => 0]);
            DB::table('hak_akses')->whereIn('id_menu', $ids)->delete();
            DB::table('menu')->whereIn('id', $ids)->delete();
        });
    }

    public function down(): void
    {
        // Menu duplikat tidak dibuat kembali; fitur tersedia di Siteplan Penjualan.
    }
};
