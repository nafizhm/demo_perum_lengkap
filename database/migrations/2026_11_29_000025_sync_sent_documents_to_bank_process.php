<?php

use App\Models\PersyaratanLegal;
use App\Services\BankHandover;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wawancara', fn (Blueprint $table) => $table->integer('id_bank_kpr')->nullable()->change());
        DB::transaction(function () {
            foreach (PersyaratanLegal::whereNotNull('tanggal_penyerahan')->get() as $record) {
                app(BankHandover::class)->sync($record);
            }
        });
    }

    public function down(): void
    {
        // Data proses bank yang sudah tercatat dipertahankan.
    }
};
