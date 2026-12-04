<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kategori_transaksi', function (Blueprint $table) {
            $table->string('kelompok_akun', 30)->nullable();
            $table->string('saldo_normal', 6)->nullable();
        });
        DB::transaction(function () {
            DB::table('menu')->where('route_name', 'kategori-transaksi.index')->update(['title' => 'COA', 'icon' => 'fa-book']);
            foreach (require database_path('data/coa_perumahan.php') as [$group, $direction, $accounts]) {
                foreach ($accounts as $code => $name) {
                    $normalBalance = (string) $code === '310102' || in_array($group, ['ASET', 'HARGA_POKOK', 'BEBAN']) ? 'DEBIT' : 'KREDIT';
                    DB::table('kategori_transaksi')->where('kode', $code)->where('kategori', $name)
                        ->whereNull('kelompok_akun')->whereNull('saldo_normal')
                        ->update(['kelompok_akun' => $group, 'saldo_normal' => $normalBalance]);
                    if (DB::table('kategori_transaksi')->where('kode', $code)->orWhere('kategori', $name)->exists()) continue;
                    DB::table('kategori_transaksi')->insert([
                        'kode' => (string) $code, 'kategori' => $name, 'jenis_kategori' => $direction,
                        'kelompok_akun' => $group,
                        'saldo_normal' => $normalBalance,
                        'stt_fix' => 0,
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // Preserve accounts: transactions may already reference them.
        Schema::table('kategori_transaksi', fn (Blueprint $table) => $table->dropColumn(['kelompok_akun', 'saldo_normal']));
        DB::table('menu')->where('route_name', 'kategori-transaksi.index')->update(['title' => 'Kategori Transaksi']);
    }
};
