<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            foreach ([
                'pengajuan-hold.index' => ['Booking', 30],
                'sppr.index' => ['SPR', 40],
                'pengajuan-berkas.index' => ['Pemberkasan', 50],
                'wawancara.index' => ['Proses Bank', 60],
                'acc-bank.index' => ['SP3K', 70],
            ] as $route => [$title, $order]) {
                DB::table('menu')->where('route_name', $route)->update(['title' => $title, 'urutan' => $order]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            foreach ([
                'pengajuan-hold.index' => ['Booking', 30],
                'sppr.index' => ['SPPR', 40],
                'wawancara.index' => ['Wawancara', 50],
                'pengajuan-berkas.index' => ['Pengajuan Berkas', 60],
                'acc-bank.index' => ['ACC Bank', 70],
            ] as $route => [$title, $order]) {
                DB::table('menu')->where('route_name', $route)->update(['title' => $title, 'urutan' => $order]);
            }
        });
    }
};
