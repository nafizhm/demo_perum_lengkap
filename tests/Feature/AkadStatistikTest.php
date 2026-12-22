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
        Schema::create('wawancara', function (Blueprint $table) {
            $table->id();
            $table->integer('id_customer');
        });
        Schema::create('wawancara_sp3k', function (Blueprint $table) {
            $table->id();
            $table->integer('id_wawancara');
            $table->integer('status');
            $table->unsignedBigInteger('angsuran_per_bulan')->nullable();
            $table->integer('tenor')->nullable();
        });
    }

    public function test_statistics_include_unique_completed_customers_with_latest_akad_and_sp3k(): void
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
        DB::table('wawancara')->insert(['id' => 1, 'id_customer' => 1]);
        DB::table('wawancara_sp3k')->insert([
            ['id_wawancara' => 1, 'status' => 2, 'angsuran_per_bulan' => 900000, 'tenor' => 180],
            ['id_wawancara' => 1, 'status' => 1, 'angsuran_per_bulan' => 1099000, 'tenor' => 240],
        ]);

        $customers = app(AkadController::class)->statistik()->getData()['customers'];
        $this->assertSame([1, 3], $customers->pluck('id')->all());
        $this->assertSame('2026-12-01', $customers[0]->tanggal_akad);
        $this->assertEquals(1099000, $customers[0]->sp3kTerakhir->angsuran_per_bulan);
        $this->assertEquals(240, $customers[0]->sp3kTerakhir->tenor);
        $this->assertNull($customers[1]->sp3kTerakhir);
    }

    public function test_statistics_route_is_resolved_before_resource_show_and_requires_login(): void
    {
        $route = app('router')->getRoutes()->match(\Illuminate\Http\Request::create('/admin/transaksi/akad/statistik'));
        $this->assertSame('akad.statistik', $route->getName());
        $this->get('/admin/transaksi/akad/statistik')->assertRedirect(route('login'));
    }
}
