<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $menus = [
            'pembayaran.index' => 'Pembayaran',
            'keuangan-retensi.index' => 'Retensi',
            'retensi.index' => 'Kategori Retensi',
            'pemasukan.index' => 'Pemasukan',
            'pengeluaran.index' => 'Pengeluaran',
            'hutang.index' => 'Hutang',
            'piutang.index' => 'Piutang',
            'mutasi-saldo.index' => 'Transfer Antar Rekening',
            'kategori-transaksi.index' => 'Kategori Transaksi',
            'laporan-arus-kas.index' => 'Laporan Keuangan',
        ];

        DB::transaction(function () use ($menus) {
            $order = 0;
            foreach ($menus as $route => $title) {
                DB::table('menu')->where('route_name', $route)->update([
                    'title' => $title,
                    'id_parent' => 0,
                    'kategori' => 'keuangan',
                    'urutan' => ++$order,
                ]);
            }
        });
    }

    public function down(): void
    {
        // Susunan menu dapat disesuaikan kembali melalui Manajemen Menu.
    }
};
