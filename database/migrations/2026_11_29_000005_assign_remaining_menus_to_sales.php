<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('menu')
            ->where(function ($query) {
                $query->whereNotIn('kategori', ['pengaturan', 'master_data', 'keuangan'])
                    ->orWhereNull('kategori');
            })
            ->update(['kategori' => 'penjualan', 'id_parent' => 0]);
    }

    public function down(): void
    {
        // Kategori dan parent dapat diatur kembali melalui Manajemen Menu.
    }
};
