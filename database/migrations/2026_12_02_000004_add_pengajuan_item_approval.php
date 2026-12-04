<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengajuan_barang_detail', function (Blueprint $table) {
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
        });
        // Preserve approvals that were recorded for the entire request previously.
        DB::table('pengajuan_barang_detail')->whereIn('id_pengajuan',
            DB::table('pengajuan_barang')->where('status', 1)->select('id'))
            ->update(['approved_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('pengajuan_barang_detail', fn (Blueprint $table) => $table->dropColumn(['approved_at', 'approved_by']));
    }
};
