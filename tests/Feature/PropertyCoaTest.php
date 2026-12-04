<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Support\MaterialTestCase;

class PropertyCoaTest extends MaterialTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('kategori_transaksi', function (Blueprint $table) {
            $table->id();
            $table->string('kode');
            $table->string('kategori');
            $table->string('jenis_kategori');
            $table->integer('stt_fix')->default(0);
        });
        foreach (['pemasukan', 'pengeluaran', 'piutang'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->integer('id_kategori_transaksi');
            });
        }
        Schema::create('log_aktivitas_pengguna', function (Blueprint $table) {
            $table->id();
            $table->integer('id_user');
            $table->string('user_name')->nullable();
            $table->text('aktivitas');
        });
        DB::table('kategori_transaksi')->insert(['id' => 4, 'kode' => '001', 'kategori' => 'Booking', 'jenis_kategori' => 'PEMASUKAN']);
        DB::table('pemasukan')->insert(['id_kategori_transaksi' => 4]);
        $id = DB::table('menu')->insertGetId(['title' => 'Kategori Transaksi', 'route_name' => 'kategori-transaksi.index', 'kategori' => 'keuangan', 'id_parent' => 0]);
        DB::table('hak_akses')->insert(['id_user' => 1, 'id_menu' => $id, 'lihat' => 1]);
        (require database_path('migrations/2026_12_02_000008_add_property_coa.php'))->up();
    }

    public function test_coa_covers_property_business_and_preserves_existing_references(): void
    {
        $this->assertDatabaseHas('menu', ['route_name' => 'kategori-transaksi.index', 'title' => 'COA']);
        $this->assertDatabaseHas('kategori_transaksi', ['id' => 4, 'kode' => '001', 'kategori' => 'Booking']);
        $this->assertDatabaseHas('pemasukan', ['id_kategori_transaksi' => 4]);
        foreach (['110204', '110306', '110307', '210101', '210103', '210104', '410102', '620101', '620102', '610101'] as $code) {
            $this->assertDatabaseHas('kategori_transaksi', ['kode' => $code]);
        }
        $this->assertDatabaseHas('kategori_transaksi', ['kode' => '110204', 'kelompok_akun' => 'ASET', 'saldo_normal' => 'DEBIT']);
        $this->assertDatabaseHas('kategori_transaksi', ['kode' => '210103', 'kelompok_akun' => 'LIABILITAS', 'saldo_normal' => 'KREDIT']);
        $this->assertDatabaseHas('kategori_transaksi', ['kode' => '310102', 'saldo_normal' => 'DEBIT']);
        $this->get(route('kategori-transaksi.index'))->assertOk()->assertSee('Chart of Accounts')->assertSee('Kelompok Akun');
        $this->getJson(route('kategori-transaksi.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('Piutang Retensi Pencairan KPR');
        $count = DB::table('kategori_transaksi')->count();
        $migration = require database_path('migrations/2026_12_02_000008_add_property_coa.php');
        $migration->down();
        $migration->up();
        $this->assertDatabaseCount('kategori_transaksi', $count);
        $this->assertDatabaseHas('kategori_transaksi', ['kode' => '110204', 'kelompok_akun' => 'ASET']);
    }

    public function test_account_validation_and_used_account_deletion_protection(): void
    {
        $payload = ['kode' => '699901', 'kategori' => 'Beban Tes', 'jenis_kategori' => 'PENGELUARAN', 'kelompok_akun' => 'BEBAN', 'saldo_normal' => 'DEBIT'];
        $this->postJson(route('kategori-transaksi.store'), $payload)->assertOk();
        $id = DB::table('kategori_transaksi')->where('kode', '699901')->value('id');
        $this->assertDatabaseHas('kategori_transaksi', $payload);
        $this->putJson(route('kategori-transaksi.update', $id), array_replace($payload, ['kelompok_akun' => 'INVALID']))->assertUnprocessable();
        $this->putJson(route('kategori-transaksi.update', $id), array_replace($payload, ['jenis_kategori' => 'INVALID']))->assertUnprocessable();
        $this->putJson(route('kategori-transaksi.update', $id), array_replace($payload, ['saldo_normal' => 'INVALID']))->assertUnprocessable();
        $this->deleteJson(route('kategori-transaksi.destroy', 4))->assertUnprocessable();
        $this->assertDatabaseHas('kategori_transaksi', ['id' => 4]);
        DB::table('kategori_transaksi')->where('id', $id)->update(['stt_fix' => 1]);
        $this->putJson(route('kategori-transaksi.update', $id), $payload)->assertUnprocessable();
        $this->deleteJson(route('kategori-transaksi.destroy', $id))->assertUnprocessable();
    }
}
