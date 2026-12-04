<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persyaratan_legal', function (Blueprint $table) {
            $table->date('tanggal_penyerahan')->nullable();
            $table->string('petugas_penerima')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('persyaratan_legal', fn (Blueprint $table) => $table->dropColumn(['tanggal_penyerahan', 'petugas_penerima']));
    }
};
