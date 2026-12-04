<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\Support\MaterialTestCase;

class PengajuanApprovalTest extends MaterialTestCase
{
    private function createRequest(): array
    {
        $id = DB::table('pengajuan_barang')->insertGetId(['tanggal' => '2026-12-02', 'id_supplier' => 1, 'total_harga' => 150000, 'jum_item' => 2, 'status' => 0]);
        $ids = [];
        foreach ([1, 2] as $quantity) {
            $ids[] = DB::table('pengajuan_barang_detail')->insertGetId(['id_pengajuan' => $id, 'id_barang' => 1, 'jumlah' => $quantity, 'harga_beli' => 50000, 'sub_total' => $quantity * 50000]);
        }
        return [$id, $ids];
    }

    public function test_selected_items_can_be_approved_in_stages(): void
    {
        [$id, $ids] = $this->createRequest();
        $this->get(route('pengajuan-barang.detail', $id))->assertOk()->assertSee('Centang Semua');
        $this->getJson(route('pengajuan-barang.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertSee('Detail');
        $this->put(route('pengajuan-barang.approve', $id), ['detail_ids' => [$ids[0]]])->assertRedirect(route('pengajuan-barang.detail', $id));
        $this->assertDatabaseHas('pengajuan_barang_detail', ['id' => $ids[0], 'approved_by' => 1]);
        $this->assertDatabaseHas('pengajuan_barang_detail', ['id' => $ids[1], 'approved_at' => null]);
        $this->assertDatabaseHas('pengajuan_barang', ['id' => $id, 'status' => 0]);
        $this->get(route('pengajuan-barang.detail', $id))->assertSee('Disetujui Sebagian');
        $this->putJson(route('pengajuan-barang.update', $id), ['tanggal' => '2026-12-02', 'id_supplier' => 1, 'id_barang' => [1], 'jumlah' => ['1'], 'harga_beli' => ['50.000']])->assertStatus(422);
        $this->deleteJson(route('pengajuan-barang.destroy', $id))->assertStatus(422);
        $this->put(route('pengajuan-barang.approve', $id), ['detail_ids' => [$ids[1]]])->assertRedirect();
        $this->assertDatabaseHas('pengajuan_barang', ['id' => $id, 'status' => 1]);
        $this->assertDatabaseHas('barang', ['id' => 1, 'stok' => 10]);
    }

    public function test_approval_rejects_empty_foreign_duplicate_and_already_approved_items(): void
    {
        [$id, $ids] = $this->createRequest();
        [, $otherIds] = $this->createRequest();
        foreach ([[], [$otherIds[0]], [$ids[0], $ids[0]], [$ids[0], $otherIds[0]]] as $selection) {
            $this->putJson(route('pengajuan-barang.approve', $id), ['detail_ids' => $selection])->assertUnprocessable();
        }
        $this->assertDatabaseHas('pengajuan_barang_detail', ['id' => $ids[0], 'approved_at' => null]);
        $this->put(route('pengajuan-barang.approve', $id), ['detail_ids' => $ids])->assertRedirect();
        $this->putJson(route('pengajuan-barang.approve', $id), ['detail_ids' => $ids])->assertUnprocessable();
    }

    public function test_view_only_user_can_read_detail_but_cannot_approve(): void
    {
        [$id, $ids] = $this->createRequest();
        DB::table('hak_akses')->update(['edit' => 0]);
        $this->get(route('pengajuan-barang.detail', $id))->assertOk()->assertDontSee('id="approve-button"', false);
        $this->putJson(route('pengajuan-barang.approve', $id), ['detail_ids' => $ids])->assertForbidden();
        DB::table('hak_akses')->update(['lihat' => 0]);
        $this->get(route('pengajuan-barang.detail', $id))->assertForbidden();
    }
}
