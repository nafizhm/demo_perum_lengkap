<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wawancara_sp3k', function (Blueprint $table) {
            $table->unsignedBigInteger('angsuran_per_bulan')->nullable();
        });

        // Seluruh tenor sebelum migrasi ini diinput dalam satuan tahun.
        DB::table('wawancara_sp3k')->whereNotNull('tenor')->update(['tenor' => DB::raw('tenor * 12')]);
    }

    public function down(): void
    {
        DB::table('wawancara_sp3k')->whereNotNull('tenor')->update(['tenor' => DB::raw('tenor / 12')]);
        Schema::table('wawancara_sp3k', function (Blueprint $table) {
            $table->dropColumn('angsuran_per_bulan');
        });
    }
};
