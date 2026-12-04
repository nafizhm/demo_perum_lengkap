<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('persyaratan_legal', function (Blueprint $table) {
            $table->unsignedBigInteger('id_bank_kpr')->nullable();
            $table->text('catatan_bank')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('persyaratan_legal', function (Blueprint $table) {
            $table->dropColumn(['id_bank_kpr', 'catatan_bank']);
        });
    }
};
