<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('progres_list_penjualan', 'stage_key')) {
            Schema::table('progres_list_penjualan', fn (Blueprint $table) => $table->string('stage_key', 30)->nullable()->unique());
        }
        if (! Schema::hasTable('siteplan_color_settings')) {
          Schema::create('siteplan_color_settings', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 10)->default('rinci');
            $table->string('ready_color', 7)->default('#ffffff');
            $table->string('process_color', 7)->default('#ffff00');
            $table->string('sold_color', 7)->default('#ff0000');
        });
        }
        DB::table('siteplan_color_settings')->insertOrIgnore(['id' => 1]);
        DB::table('progres_list_penjualan')->update(['stt_tampil' => 0]);
        foreach ([
            'ready' => [1, 'Ready', '#ffffff'],
            'booking' => [17, 'Booking', '#42f202'],
            'spr' => [null, 'SPR', '#ffff00'],
            'pemberkasan' => [null, 'Pemberkasan', '#38bdf8'],
            'bank' => [7, 'Proses Bank', '#ff8000'],
            'sp3k' => [4, 'SP3K', '#008000'],
            'akad' => [3, 'Akad Kredit', '#ff0000'],
            'bast' => [null, 'Serah Terima Unit (BAST)', '#8b5cf6'],
        ] as $key => [$id, $label, $color]) {
            $values = ['stage_key' => $key, 'status_progres' => $label, 'warna' => $color,
                'urutan' => array_search($key, ['ready', 'booking', 'spr', 'pemberkasan', 'bank', 'sp3k', 'akad', 'bast']) + 1,
                'short_name' => $key === 'pemberkasan' ? 'BRKS' : strtoupper($key), 'keterangan' => '', 'stt_tampil' => 1];
            if ($id && DB::table('progres_list_penjualan')->where('id', $id)->exists()) {
                DB::table('progres_list_penjualan')->where('id', $id)->update($values);
            } else { DB::table('progres_list_penjualan')->updateOrInsert(['stage_key' => $key], $values); }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('siteplan_color_settings');
        Schema::table('progres_list_penjualan', fn (Blueprint $table) => $table->dropColumn('stage_key'));
    }
};
