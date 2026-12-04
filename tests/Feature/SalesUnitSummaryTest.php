<?php

namespace Tests\Feature;

use App\Support\SalesUnitSummary;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SalesUnitSummaryTest extends TestCase
{
    public function test_counts_unique_units_and_requires_completed_akad(): void
    {
        foreach ([
            'lokasi_kavling' => [], 'kavling_peta' => [],
            'customer' => ['id_kavling', 'stt_arsip'],
            'pengajuan_hold' => ['id_kavling', 'stt_reg'],
            'detail_akad' => ['id_customer', 'status'],
        ] as $name => $columns) {
            Schema::create($name, function (Blueprint $table) use ($columns) {
                $table->id();
                foreach ($columns as $column) { $table->integer($column)->nullable(); }
            });
        }
        DB::table('lokasi_kavling')->insert(['id' => 1]);
        foreach (range(1, 7) as $id) { DB::table('kavling_peta')->insert(['id' => $id]); }
        DB::table('customer')->insert([
            ['id' => 1, 'id_kavling' => 1, 'stt_arsip' => 0],
            ['id' => 2, 'id_kavling' => 2, 'stt_arsip' => 0],
            ['id' => 3, 'id_kavling' => 3, 'stt_arsip' => null],
            ['id' => 4, 'id_kavling' => 4, 'stt_arsip' => 1],
        ]);
        DB::table('detail_akad')->insert([
            ['id_customer' => 1, 'status' => 2], ['id_customer' => 1, 'status' => 2],
            ['id_customer' => 2, 'status' => 1], ['id_customer' => 4, 'status' => 2],
        ]);
        DB::table('pengajuan_hold')->insert([
            ['id_kavling' => 1, 'stt_reg' => 1], ['id_kavling' => 5, 'stt_reg' => 1],
            ['id_kavling' => 5, 'stt_reg' => 1], ['id_kavling' => 6, 'stt_reg' => 3],
        ]);
        $this->assertSame([
            'jumlah_project' => 1, 'total_unit' => 7,
            'unit_proses' => 3, 'unit_terjual' => 1, 'unit_ready' => 3,
        ], SalesUnitSummary::metrics());
    }
}
