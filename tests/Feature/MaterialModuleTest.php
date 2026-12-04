<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Support\MaterialTestCase;

class MaterialModuleTest extends MaterialTestCase
{
    public function test_pengajuan_status_is_managed_by_server_and_preserved_on_edit(): void
    {
        $this->get(route('pengajuan-barang.create'))->assertOk()->assertDontSee('name="status"', false);
        $payload = ['tanggal' => '2026-12-02', 'id_supplier' => 1, 'id_barang' => [1], 'jumlah' => ['2'], 'harga_beli' => ['50.000']];
        $this->postJson(route('pengajuan-barang.store'), $payload)->assertOk();
        $this->assertDatabaseHas('pengajuan_barang', ['id' => 1, 'status' => 0]);
        $this->postJson(route('pengajuan-barang.store'), $payload + ['status' => 1])->assertOk();
        $this->assertDatabaseHas('pengajuan_barang', ['id' => 2, 'status' => 0]);
        DB::table('pengajuan_barang')->where('id', 1)->update(['status' => 1]);
        $this->get(route('pengajuan-barang.show', 1))->assertOk()->assertDontSee('name="status"', false);
        $this->putJson(route('pengajuan-barang.update', 1), $payload)->assertOk();
        $this->assertDatabaseHas('pengajuan_barang', ['id' => 1, 'status' => 1]);
        $this->putJson(route('pengajuan-barang.update', 1), $payload + ['status' => 0])->assertOk();
        $this->assertDatabaseHas('pengajuan_barang', ['id' => 1, 'status' => 1]);
    }

    public function test_module_and_all_material_pages_render_with_destination_keys(): void
    {
        $this->get(route('modul.material'))->assertRedirect(route('material-dashboard.index'));
        foreach ([
            'material-dashboard.index', 'pengajuan-barang.index', 'pengajuan-barang.create', 'barang-masuk.index', 'barang-masuk.create',
            'barang-keluar.index', 'barang-keluar.create', 'supplier.index', 'satuan.index', 'barang.index',
            'tukang.index', 'master-project.index', 'setting-proyek.index', 'pemasukan-barang.index',
            'pengeluaran-barang.index', 'pemakaian-per-unit.index', 'pemakaian-per-proyek.index', 'stok-barang.index',
        ] as $route) {
            $this->get(route($route))->assertOk()->assertSessionHas('active_module', 'material');
        }
        $this->get(route('pengajuan-barang.index'))->assertSee('Gudang')->assertSee('Rincian Stok Barang')->assertDontSee('Jasa Harian');
        $this->getJson(route('setting-proyek.units-by-lokasi', 10))->assertOk()->assertJsonPath('0.id_kavling', 20);
        $this->getJson(route('laporan.get-units', ['id_lokasi' => 10]))->assertOk()->assertJsonPath('data.0.id_kavling', 20);
    }

    public function test_permissions_are_preserved_and_unpermitted_users_cannot_read_or_write(): void
    {
        $this->assertDatabaseMissing('hak_akses', ['id_user' => 2]);
        $this->assertDatabaseCount('menu', 17);
        DB::table('hak_akses')->update(['tambah' => 0, 'hapus' => 0]);
        $this->postJson(route('barang-masuk.store'), [])->assertForbidden();
        $this->deleteJson(route('barang-masuk.destroy', 1))->assertForbidden();
        $user = new User;
        $user->id = 2;
        $this->actingAs($user)->get(route('modul.material'))->assertForbidden();
        $this->getJson(route('stok-barang.data'))->assertForbidden();
        $this->get(route('material-dashboard.index'))->assertForbidden();
        $this->postJson(route('pengajuan-barang.store'), [])->assertForbidden();
    }

    public function test_pengajuan_does_not_change_stock_and_receipts_update_and_delete_restore_stock(): void
    {
        $payload = ['tanggal' => '2026-12-01', 'id_supplier' => 1, 'id_barang' => [1], 'jumlah' => ['5'], 'harga_beli' => ['50.000']];
        $this->postJson(route('pengajuan-barang.store'), $payload + ['status' => 1])->assertOk();
        $this->assertDatabaseHas('barang', ['id' => 1, 'stok' => 10]);
        $this->get(route('pengajuan-barang.show', 1))->assertOk();
        $this->postJson(route('barang-masuk.store'), $payload + ['nama_penerima' => 'Penerima'])->assertOk();
        $this->assertDatabaseHas('barang', ['id' => 1, 'stok' => 15]);
        $this->get(route('barang-masuk.show', 1))->assertOk();
        $this->get(route('barang-masuk.nota', 1))->assertOk();
        $this->putJson(route('barang-masuk.update', 1), array_replace($payload, ['jumlah' => ['8'], 'nama_penerima' => 'Penerima']))->assertOk();
        $this->assertDatabaseHas('barang', ['id' => 1, 'stok' => 18]);
        $this->deleteJson(route('barang-masuk.destroy', 1))->assertOk();
        $this->assertDatabaseHas('barang', ['id' => 1, 'stok' => 10]);
        $this->assertDatabaseCount('history_barang', 0);
    }

    public function test_unit_setup_outgoing_stock_and_reports_use_existing_location_and_unit_ids(): void
    {
        $this->postJson(route('setting-proyek.store'), ['id_lokasi' => 10, 'id_kavling' => 20, 'id_master_project' => 1, 'status_proyek' => 1])->assertOk();
        $this->getJson(route('barang-keluar.unit-by-lokasi', 10))->assertOk()->assertJsonPath('0.id_kavling', 20);
        $payload = ['mode' => 'unit', 'tanggal' => '2026-12-01', 'id_lokasi' => 10, 'id_kavling' => 20, 'id_tukang' => 1,
            'id_barang' => [1], 'jumlah' => ['3'], 'id_master_project_pekerjaan' => [1]];
        $this->postJson(route('barang-keluar.store'), $payload)->assertOk();
        $this->assertDatabaseHas('barang', ['id' => 1, 'stok' => 7]);
        $this->get(route('barang-keluar.show', 1))->assertOk();
        $this->get(route('barang-keluar.nota', 1))->assertOk()->assertSee('A-01');
        $this->getJson(route('pemakaian-per-unit.data', ['tahun' => 2026]))->assertOk()->assertJsonPath('data.0.c1', 'A-01');
        $this->getJson(route('pengeluaran-barang.data', ['tahun' => 2026]))->assertOk()->assertJsonCount(1, 'data');
        $this->putJson(route('barang-keluar.update', 1), array_replace($payload, ['jumlah' => ['4']]))->assertOk();
        $this->assertDatabaseHas('barang', ['id' => 1, 'stok' => 6]);
        $this->deleteJson(route('barang-keluar.destroy', 1))->assertOk();
        $this->assertDatabaseHas('barang', ['id' => 1, 'stok' => 10]);
    }

    public function test_invalid_quantities_do_not_change_stock(): void
    {
        $payload = ['tanggal' => '2026-12-01', 'id_supplier' => 1, 'nama_penerima' => 'Penerima', 'id_barang' => [1], 'harga_beli' => ['50.000']];
        foreach (['0', '-2', 'abc'] as $jumlah) {
            $this->postJson(route('barang-masuk.store'), $payload + ['jumlah' => [$jumlah]])->assertUnprocessable();
        }
        $this->assertDatabaseCount('barang_masuk', 0);
        $this->assertDatabaseHas('barang', ['id' => 1, 'stok' => 10]);
    }

    public function test_stock_report_export_is_an_excel_workbook(): void
    {
        $response = $this->get(route('stok-barang.export', ['tipe' => 'semua', 'format' => 'excel']));
        $response->assertOk()->assertDownload('laporan_rincian_stok_barang.xlsx');
        $path = $response->baseResponse->getFile()->getPathname();
        $sheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($path)->getActiveSheet();
        $this->assertSame('Semen', $sheet->getCell('C2')->getValue());
        unlink($path);
    }

    public function test_non_unit_usage_report_and_stock_limit(): void
    {
        DB::table('master_project')->where('id', 1)->update(['jenis_proyek' => 'Saluran', 'jenis_pekerjaan' => 'non_unit']);
        $payload = ['mode' => 'non-unit', 'tanggal' => '2026-12-01', 'id_lokasi' => 10, 'id_project' => 1, 'id_tukang' => 1,
            'id_barang' => [1], 'jumlah' => ['3'], 'id_master_project_pekerjaan' => [1]];
        $this->postJson(route('barang-keluar.store'), $payload)->assertOk();
        $this->getJson(route('pemakaian-per-proyek.data', ['tahun' => 2026]))->assertOk()->assertJsonPath('data.0.c1', 'Saluran');
        $this->postJson(route('barang-keluar.store'), array_replace($payload, ['jumlah' => ['8']]))->assertStatus(500)
            ->assertJsonPath('status', 'error');
        $this->assertDatabaseCount('barang_keluar', 1);
        $this->assertDatabaseHas('barang', ['id' => 1, 'stok' => 7]);
        $this->get(route('master-project.pekerjaan.index', 1))->assertOk()->assertDontSee('Data Jasa');
        $this->get(route('master-project.material', 1))->assertOk()->assertSee('Semen');
    }

    public function test_receipt_payments_cannot_exceed_total_and_paid_receipts_cannot_be_edited(): void
    {
        $payload = ['tanggal' => '2026-12-01', 'id_supplier' => 1, 'nama_penerima' => 'Penerima', 'id_barang' => [1], 'jumlah' => ['2'], 'harga_beli' => ['50.000']];
        $this->postJson(route('barang-masuk.store'), $payload)->assertOk();
        $payment = ['tanggal_pembayaran' => '2026-12-01', 'jumlah_bayar' => '100.001'];
        $this->postJson(route('barang-masuk.payment.store', 1), $payment)->assertUnprocessable();
        $this->postJson(route('barang-masuk.payment.store', 1), array_replace($payment, ['jumlah_bayar' => '100.000']))->assertOk();
        $this->assertDatabaseHas('barang_masuk', ['id' => 1, 'terbayar' => 100000]);
        $this->getJson(route('barang-masuk.payment-info', 1))->assertOk();
        $this->putJson(route('barang-masuk.update', 1), $payload)->assertUnprocessable();
    }

    public function test_stock_report_pdf_has_pdf_content(): void
    {
        $response = $this->get(route('stok-barang.export', ['tipe' => 'semua', 'format' => 'pdf']));
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_dashboard_inventory_monthly_statistics_and_six_month_trend(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-01 12:00:00', 'Asia/Jakarta'));
        DB::table('barang')->insert([
            ['nama' => 'Pasir', 'id_satuan' => 1, 'stok' => 2, 'stok_awal' => 2, 'stok_minimal' => 2, 'harga_beli' => 10000],
            ['nama' => 'Besi', 'id_satuan' => 1, 'stok' => 0, 'stok_awal' => 0, 'stok_minimal' => 1, 'harga_beli' => 20000],
        ]);
        foreach (['2026-06-30', '2026-07-01', '2026-11-30', '2026-12-01', '2026-12-31', '2027-01-01'] as $date) {
            DB::table('barang_masuk')->insert(['tanggal' => $date]);
        }
        DB::table('barang_keluar')->insert(['tanggal' => '2026-12-01']);
        DB::table('pengajuan_barang')->insert([
            ['tanggal' => '2026-06-01', 'status' => 0],
            ['tanggal' => '2026-12-01', 'status' => 0],
            ['tanggal' => '2026-12-01', 'status' => 1],
            ['tanggal' => '2026-11-01', 'status' => 1],
        ]);
        $this->get(route('material-dashboard.index'))->assertOk()
            ->assertViewHas('stats', [
                'items' => 3, 'value' => 520000, 'low' => 2, 'empty' => 1,
                'pending' => 2, 'approved' => 1, 'incoming' => 2, 'outgoing' => 1,
            ])
            ->assertViewHas('chart', fn ($chart) => count($chart['labels']) === 6
                && $chart['incoming'] === [1, 0, 0, 0, 1, 2] && $chart['outgoing'] === [0, 0, 0, 0, 0, 1])
            ->assertViewHas('lowStock', fn ($rows) => $rows->pluck('nama')->all() === ['Besi', 'Pasir'])
            ->assertSee('Desember 2026')->assertSee('Rp 520.000');
        $this->travelBack();
    }

    public function test_dashboard_handles_empty_inventory_and_paginates_low_stock(): void
    {
        DB::table('barang')->delete();
        $this->get(route('material-dashboard.index'))->assertOk()
            ->assertViewHas('stats', fn ($stats) => $stats['items'] === 0 && $stats['value'] === 0)
            ->assertSee('Tidak ada barang dengan stok menipis.');
        for ($i = 0; $i < 11; $i++) {
            DB::table('barang')->insert(['nama' => 'Barang ' . $i, 'id_satuan' => 1, 'stok' => 0, 'stok_minimal' => 1, 'harga_beli' => 1000]);
        }
        $this->get(route('material-dashboard.index', ['page' => 2]))->assertOk()
            ->assertViewHas('lowStock', fn ($rows) => $rows->total() === 11 && $rows->count() === 1);
    }
}
