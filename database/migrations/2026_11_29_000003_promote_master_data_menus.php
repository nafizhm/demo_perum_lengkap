<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')->where('kategori', 'master_data')->update(['id_parent' => 0]);
    }

    public function down(): void
    {
        // Parent dapat diatur kembali melalui Manajemen Menu.
    }
};
