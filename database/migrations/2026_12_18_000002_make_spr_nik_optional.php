<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sppr', function (Blueprint $table) {
            $table->string('nik', 20)->nullable()->change();
        });
    }

    public function down(): void
    {
        // Keep existing SPR records with no NIK when reverting this migration.
        \Illuminate\Support\Facades\DB::table('sppr')->whereNull('nik')->update(['nik' => '']);
        Schema::table('sppr', function (Blueprint $table) {
            $table->string('nik', 20)->nullable(false)->change();
        });
    }
};
