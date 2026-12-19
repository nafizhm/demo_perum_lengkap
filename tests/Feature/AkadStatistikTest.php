<?php

namespace Tests\Feature;

use App\Http\Controllers\Transaksi\AkadController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AkadStatistikTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        Schema::create('customer', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap');
            $table->integer('id_lokasi')->nullable();
            $table->integer('id_kavling')->nullable();
            $table->decimal('total_harga', 18, 2);
        });
        Schema::create('lokasi_kavling', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kavling');
        });
        Schema::create('kavling_peta', function (Blueprint $table) {
            $table->id();
            $table->string('kode_kavling');
        });
        Schema::create('akad', function (Blueprint $table) {
            $table->id();
            $table->date('tgl_akad');
        });
        Schema::create('detail_akad', function (Blueprint $table) {
            $table->id();
            $table->integer('id_customer');
            $table->integer('id_akad');
            $table->integer('status');
        });
        Schema::create('pemasukan', function (Blueprint $table) {
            $table->id();
            $table->integer('id_customer');
            $table->decimal('nominal', 18, 2);
            $table->string('keterangan')->nullable();
        });
    }

    public function test_completed_customers_are_unique_and_actual_payments_are_summed(): void
    {
        foreach ([1, 2, 3, 4] as $id) {
            DB::table('customer')->insert(['id' => $id, 'nama_lengkap' => 'Customer ' . $id, 'total_harga' => 200000000]);
        }
        DB::table('akad')->insert([
            ['id' => 1, 'tgl_akad' => '2026-11-01'],
            ['id' => 2, 'tgl_akad' => '2026-12-01'],
        ]);
        DB::table('detail_akad')->insert([
            ['id_customer' => 1, 'id_akad' => 1, 'status' => 2],
            ['id_customer' => 1, 'id_akad' => 2, 'status' => 2],
            ['id_customer' => 2, 'id_akad' => 2, 'status' => 1],
            ['id_customer' => 3, 'id_akad' => 1, 'status' => 2],
            ['id_customer' => 4, 'id_akad' => 99, 'status' => 2],
        ]);
        DB::table('pemasukan')->insert([
            ['id_customer' => 1, 'nominal' => 10000000, 'keterangan' => null],
            ['id_customer' => 1, 'nominal' => 150000000, 'keterangan' => 'Pencairan KPR'],
            ['id_customer' => 1, 'nominal' => 5000000, 'keterangan' => 'Biaya ganti nama customer'],
        ]);

        $customers = app(AkadController::class)->statistik()->getData()['customers'];
        $this->assertSame([1, 3], $customers->pluck('id')->all());
        $this->assertSame('2026-12-01', $customers[0]->tanggal_akad);
        $this->assertEquals(160000000, $customers[0]->total_terbayar);
        $this->assertEquals(40000000, $customers[0]->sisa_bayar);
        $this->assertEquals(200000000, $customers[1]->sisa_bayar);

        DB::table('pemasukan')->insert(['id_customer' => 1, 'nominal' => 50000000]);
        $customers = app(AkadController::class)->statistik()->getData()['customers'];
        $this->assertEquals(0, $customers[0]->sisa_bayar);
    }

    public function test_statistics_route_is_resolved_before_resource_show_and_requires_login(): void
    {
        $route = app('router')->getRoutes()->match(\Illuminate\Http\Request::create('/admin/transaksi/akad/statistik'));
        $this->assertSame('akad.statistik', $route->getName());
        $this->get('/admin/transaksi/akad/statistik')->assertRedirect(route('login'));
    }
}
