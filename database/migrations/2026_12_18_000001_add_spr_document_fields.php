<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sppr', function (Blueprint $table) {
            $table->string('type_luas_tanah', 100)->nullable();
            $table->unsignedBigInteger('id_lokasi')->nullable()->index();
            $table->unsignedSmallInteger('tahun_pembangunan')->nullable();
            $table->string('id_rumah', 100)->nullable();
            $table->bigInteger('uang_muka_user')->nullable();
            $table->bigInteger('sb_um')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sppr', function (Blueprint $table) {
            $table->dropColumn(['type_luas_tanah', 'id_lokasi', 'tahun_pembangunan', 'id_rumah', 'uang_muka_user', 'sb_um']);
        });
    }
};
