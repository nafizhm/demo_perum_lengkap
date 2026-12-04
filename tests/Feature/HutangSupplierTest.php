<?php

namespace Tests\Feature;

use App\Models\BarangMasuk;
use App\Services\HutangSupplierService;
use Illuminate\Support\Facades\DB;
use Tests\Support\MaterialTestCase;

class HutangSupplierTest extends MaterialTestCase
{
    private function receiptPayload(): array
    {
        return ['tanggal' => '2026-12-02', 'id_supplier' => 1, 'nama_penerima' => 'Penerima',
            'id_barang' => [1], 'jumlah' => ['5'], 'harga_beli' => ['50.000']];
    }

    private function grantFinanceAccess(): int
    {
        $id = DB::table('menu')->insertGetId(['title' => 'Hutang', 'route_name' => 'hutang.index', 'kategori' => 'keuangan', 'id_parent' => 0]);
        DB::table('hak_akses')->insert(['id_user' => 1, 'id_menu' => $id, 'lihat' => 1]);
        return $id;
    }

    public function test_receipt_creates_one_debt_and_payments_reduce_dashboard_balance(): void
    {
        $this->grantFinanceAccess();
        $this->postJson(route('barang-masuk.store'), $this->receiptPayload())->assertOk();
        $this->assertDatabaseHas('hutang_supplier', ['id_barang_masuk' => 1, 'nominal' => 250000, 'terbayar' => 0, 'sisa_bayar' => 250000]);
        app(HutangSupplierService::class)->sync(BarangMasuk::findOrFail(1));
        $this->assertDatabaseCount('hutang_supplier', 1);
        $this->get(route('keuangan-dashboard.index'))->assertOk()->assertSee('Hutang Supplier')
            ->assertViewHas('supplierDebt', fn ($summary) => (int) $summary->sisa_bayar === 250000 && (int) $summary->tagihan_aktif === 1);
        $this->postJson(route('barang-masuk.payment.store', 1), ['tanggal_pembayaran' => '2026-12-02', 'jumlah_bayar' => '100.000'])->assertOk();
        $this->assertDatabaseHas('hutang_supplier', ['terbayar' => 100000, 'sisa_bayar' => 150000]);
        $this->postJson(route('barang-masuk.payment.store', 1), ['tanggal_pembayaran' => '2026-12-02', 'jumlah_bayar' => '200.000'])->assertUnprocessable();
        $this->assertDatabaseHas('hutang_supplier', ['terbayar' => 100000, 'sisa_bayar' => 150000]);
        $this->postJson(route('barang-masuk.payment.store', 1), ['tanggal_pembayaran' => '2026-12-02', 'jumlah_bayar' => '150.000'])->assertOk();
        $this->get(route('keuangan-dashboard.index'))->assertOk()
            ->assertViewHas('supplierDebt', fn ($summary) => (int) $summary->sisa_bayar === 0 && (int) $summary->terbayar === 250000 && (int) $summary->tagihan_aktif === 0);
    }

    public function test_edit_and_delete_keep_debt_in_sync_and_reject_total_below_payments(): void
    {
        $this->postJson(route('barang-masuk.store'), $this->receiptPayload())->assertOk();
        $this->putJson(route('barang-masuk.update', 1), array_replace($this->receiptPayload(), ['jumlah' => ['6']]))->assertOk();
        $this->assertDatabaseHas('hutang_supplier', ['nominal' => 300000, 'sisa_bayar' => 300000]);
        $this->postJson(route('barang-masuk.payment.store', 1), ['tanggal_pembayaran' => '2026-12-02', 'jumlah_bayar' => '100.000'])->assertOk();
        $this->putJson(route('barang-masuk.update', 1), array_replace($this->receiptPayload(), ['jumlah' => ['1']]))->assertUnprocessable();
        $this->assertDatabaseHas('hutang_supplier', ['nominal' => 300000, 'terbayar' => 100000, 'sisa_bayar' => 200000]);
        $this->deleteJson(route('barang-masuk.destroy', 1))->assertOk();
        $this->assertDatabaseCount('hutang_supplier', 0);
    }

    public function test_existing_receipts_are_backfilled_using_actual_payments_and_permissions_are_respected(): void
    {
        $this->postJson(route('barang-masuk.store'), $this->receiptPayload())->assertOk();
        $this->postJson(route('barang-masuk.payment.store', 1), ['tanggal_pembayaran' => '2026-12-02', 'jumlah_bayar' => '100.000'])->assertOk();
        $migration = require database_path('migrations/2026_12_02_000006_create_hutang_supplier.php');
        $migration->down();
        $migration->up();
        $this->assertDatabaseHas('hutang_supplier', ['id_barang_masuk' => 1, 'terbayar' => 100000, 'sisa_bayar' => 150000]);
        $this->get(route('keuangan-dashboard.index'))->assertOk()->assertDontSee('Hutang Supplier');
        $permissionId = $this->grantFinanceAccess();
        $this->get(route('keuangan-dashboard.index'))->assertOk()->assertSee('Hutang Supplier');
        DB::table('hak_akses')->where('id_menu', $permissionId)->update(['lihat' => 0]);
        $this->get(route('keuangan-dashboard.index'))->assertOk()->assertDontSee('Hutang Supplier');
    }
}
