<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hutang_supplier', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_barang_masuk')->unique();
            $table->unsignedBigInteger('id_supplier')->index();
            $table->date('tanggal');
            $table->unsignedBigInteger('nominal')->default(0);
            $table->unsignedBigInteger('terbayar')->default(0);
            $table->unsignedBigInteger('sisa_bayar')->default(0);
        });

        DB::table('barang_masuk')->orderBy('id')->chunkById(200, function ($receipts) {
            foreach ($receipts as $receipt) {
                $paid = (int) DB::table('barang_masuk_pembayaran')->where('id_barang_masuk', $receipt->id)->sum('jumlah_bayar');
                DB::table('hutang_supplier')->updateOrInsert(['id_barang_masuk' => $receipt->id], [
                    'id_supplier' => $receipt->id_supplier, 'tanggal' => $receipt->tanggal,
                    'nominal' => (int) $receipt->total_harga, 'terbayar' => $paid,
                    'sisa_bayar' => max(0, (int) $receipt->total_harga - $paid),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hutang_supplier');
    }
};
