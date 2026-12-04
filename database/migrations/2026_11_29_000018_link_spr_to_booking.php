<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sppr', function (Blueprint $table) {
            $table->integer('id_customer')->nullable()->change();
            $table->unsignedBigInteger('id_booking')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('sppr', fn (Blueprint $table) => $table->dropColumn('id_booking'));
    }
};
