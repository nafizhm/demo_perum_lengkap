<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('retensi', function (Blueprint $table) {
            $table->string('singkatan', 50)->nullable()->after('nama_retensi');
        });
    }

    public function down(): void
    {
        Schema::table('retensi', function (Blueprint $table) {
            $table->dropColumn('singkatan');
        });
    }
};
