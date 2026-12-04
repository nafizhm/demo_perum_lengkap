<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->where('route_name', 'jenis-berkas.index')
            ->update(['kategori' => 'pengaturan', 'id_parent' => 0]);
    }

    public function down(): void
    {
        DB::table('menu')->where('route_name', 'jenis-berkas.index')
            ->update(['kategori' => 'master_data', 'id_parent' => 0]);
    }
};
