<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\MaterialTestCase;

class KeuanganDashboardSummaryTest extends MaterialTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('customer', fn (Blueprint $table) => $table->id());
        Schema::create('piutang', function (Blueprint $table) {
            $table->id();
            $table->integer('id_customer');
            $table->integer('nominal');
            $table->integer('terbayar');
            $table->integer('sisa_bayar');
        });
        Schema::create('pemasukan', function (Blueprint $table) {
            $table->id();
            $table->integer('id_customer');
            $table->integer('id_kategori_transaksi');
        });
        Schema::create('pemasukan_retensi', function (Blueprint $table) {
            $table->id();
            $table->integer('id_pemasukan');
            $table->integer('id_retensi');
            $table->integer('nominal');
        });
        foreach (['piutang.index', 'keuangan-retensi.index'] as $index => $route) {
            $id = DB::table('menu')->insertGetId(['title' => $route, 'route_name' => $route, 'kategori' => 'keuangan', 'id_parent' => 0, 'urutan' => $index + 1]);
            DB::table('hak_akses')->insert(['id_user' => 1, 'id_menu' => $id, 'lihat' => 1]);
        }
    }

    public function test_customer_and_kpr_totals_exclude_unrelated_entries(): void
    {
        DB::table('piutang')->insert([
            ['id_customer' => 1, 'nominal' => 100000, 'terbayar' => 40000, 'sisa_bayar' => 60000],
            ['id_customer' => 1, 'nominal' => 50000, 'terbayar' => 50000, 'sisa_bayar' => 0],
            ['id_customer' => 0, 'nominal' => 999999, 'terbayar' => 0, 'sisa_bayar' => 999999],
        ]);
        DB::table('customer')->insert(['id' => 1]);
        DB::table('pemasukan')->insert([
            ['id' => 1, 'id_customer' => 1, 'id_kategori_transaksi' => 4],
            ['id' => 2, 'id_customer' => 1, 'id_kategori_transaksi' => 1],
            ['id' => 3, 'id_customer' => 999, 'id_kategori_transaksi' => 4],
        ]);
        DB::table('pemasukan_retensi')->insert([
            ['id_pemasukan' => 1, 'id_retensi' => 1, 'nominal' => 10000],
            ['id_pemasukan' => 1, 'id_retensi' => 2, 'nominal' => 20000],
            ['id_pemasukan' => 2, 'id_retensi' => 1, 'nominal' => 999999],
            ['id_pemasukan' => 3, 'id_retensi' => 1, 'nominal' => 999999],
        ]);
        $this->get(route('keuangan-dashboard.index'))->assertOk()
            ->assertSee('Piutang Customer')->assertSee('Retensi Pencairan KPR')
            ->assertViewHas('customerReceivables', fn ($summary) => (int) $summary->nominal === 150000 && (int) $summary->sisa_bayar === 60000 && (int) $summary->terbayar === 90000 && (int) $summary->customer_aktif === 1)
            ->assertViewHas('kprRetention', fn ($summary) => (int) $summary->nominal === 30000 && (int) $summary->customer_count === 1 && (int) $summary->jenis_count === 2);
        DB::table('hak_akses')->update(['lihat' => 0]);
        $this->get(route('keuangan-dashboard.index'))->assertOk()->assertDontSee('Piutang Customer')->assertDontSee('Retensi Pencairan KPR');
    }

    public function test_dashboard_menu_is_first_and_grants_only_existing_finance_users_view_access(): void
    {
        $migration = require database_path('migrations/2026_12_02_000007_add_keuangan_dashboard_menu.php');
        $migration->up();
        $menu = DB::table('menu')->where('route_name', 'keuangan-dashboard.index')->first();
        $this->assertSame($menu->id, DB::table('menu')->where('kategori', 'keuangan')->orderBy('urutan')->value('id'));
        $this->assertDatabaseHas('hak_akses', ['id_menu' => $menu->id, 'id_user' => 1, 'lihat' => 1, 'tambah' => 0, 'edit' => 0, 'hapus' => 0]);
        $this->assertDatabaseMissing('hak_akses', ['id_menu' => $menu->id, 'id_user' => 2]);
        $this->get(route('keuangan-dashboard.index'))->assertOk()
            ->assertSee('href="'.route('keuangan-dashboard.index').'"', false)
            ->assertSee('Rp 0');
        $migration->down();
        $this->assertDatabaseMissing('menu', ['route_name' => 'keuangan-dashboard.index']);
        $this->assertDatabaseMissing('hak_akses', ['id_menu' => $menu->id]);
    }
}
