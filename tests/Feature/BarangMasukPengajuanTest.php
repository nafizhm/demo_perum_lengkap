<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\Support\MaterialTestCase;

class BarangMasukPengajuanTest extends MaterialTestCase
{
    private function seedPengajuan(): int
    {
        $id = DB::table('pengajuan_barang')->insertGetId(['tanggal' => '2026-12-02', 'id_supplier' => 1, 'status' => 0]);
        DB::table('pengajuan_barang_detail')->insert([
            'id_pengajuan' => $id, 'id_barang' => 1, 'jumlah' => 5, 'harga_beli' => 50000,
            'sub_total' => 250000, 'approved_at' => now(), 'approved_by' => 1,
        ]);
        return $id;
    }

    private function payload(int $id): array
    {
        return ['sumber' => 'pengajuan', 'id_pengajuan' => $id, 'tanggal' => '2026-12-02', 'id_supplier' => 1,
            'nama_penerima' => 'Penerima', 'id_barang' => [1], 'jumlah' => ['3'], 'harga_beli' => ['50.000']];
    }

    public function test_form_offers_both_modes_and_fills_only_remaining_approved_items(): void
    {
        $id = $this->seedPengajuan();
        $this->get(route('barang-masuk.index'))->assertOk()
            ->assertSee('Tambah Barang Masuk')->assertSee('Barang Masuk dari Pengajuan');
        $this->get(route('barang-masuk.create'))->assertOk()->assertDontSee('name="id_pengajuan"', false);
        $this->get(route('barang-masuk.create', ['sumber' => 'pengajuan']))->assertOk()
            ->assertSee('name="id_pengajuan"', false)
            ->assertViewHas('pengajuanOptions', fn ($options) => $options->first()['items']->first()['jumlah'] === 5);
        $this->postJson(route('barang-masuk.store'), $this->payload($id))->assertOk();
        $this->assertDatabaseHas('barang_masuk', ['id' => 1, 'id_pengajuan' => $id, 'total_harga' => 150000]);
        $this->assertDatabaseHas('barang', ['id' => 1, 'stok' => 13]);
        $this->get(route('barang-masuk.create', ['sumber' => 'pengajuan']))->assertOk()
            ->assertViewHas('pengajuanOptions', fn ($options) => $options->first()['items']->first()['jumlah'] === 2);
        $this->postJson(route('barang-masuk.store'), $this->payload($id))->assertUnprocessable();
        $this->postJson(route('barang-masuk.store'), array_replace($this->payload($id), ['jumlah' => ['2']]))->assertOk();
        $this->get(route('barang-masuk.create', ['sumber' => 'pengajuan']))->assertOk()
            ->assertViewHas('pengajuanOptions', fn ($options) => $options->isEmpty());
        $this->assertDatabaseHas('barang', ['id' => 1, 'stok' => 15]);
        $this->putJson(route('barang-masuk.update', 1), $this->payload($id))->assertOk();
        $this->assertDatabaseHas('barang_masuk', ['id' => 1, 'id_pengajuan' => $id]);
        $this->putJson(route('barang-masuk.update', 1), array_replace($this->payload($id), ['jumlah' => ['4']]))->assertUnprocessable();
    }

    public function test_unapproved_items_wrong_supplier_and_missing_reference_are_rejected(): void
    {
        $id = $this->seedPengajuan();
        $payload = $this->payload($id);
        unset($payload['id_pengajuan']);
        $this->postJson(route('barang-masuk.store'), $payload)->assertUnprocessable();
        DB::table('supplier')->insert(['id' => 2, 'nama' => 'Supplier Lain']);
        $this->postJson(route('barang-masuk.store'), array_replace($this->payload($id), ['id_supplier' => 2]))->assertUnprocessable();
        DB::table('pengajuan_barang_detail')->where('id_pengajuan', $id)->update(['approved_at' => null]);
        $this->postJson(route('barang-masuk.store'), $this->payload($id))->assertUnprocessable();
        $this->assertDatabaseCount('barang_masuk', 0);
        $this->assertDatabaseHas('barang', ['id' => 1, 'stok' => 10]);
        DB::table('hak_akses')->update(['tambah' => 0]);
        $this->postJson(route('barang-masuk.store'), $this->payload($id))->assertForbidden();
    }
}
