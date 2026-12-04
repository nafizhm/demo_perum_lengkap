<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\Support\MaterialTestCase;

class ProyekModuleTest extends MaterialTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'pembayaran_jasa' => ['id_setting_proyek', 'id_master_project_detail', 'id_jasa_custom', 'id_tukang', 'tanggal_pembayaran', 'jumlah_bayar', 'keterangan', 'bukti_bayar', 'bukti_bayar_original_name', 'bukti_bayar_extension'],
            'pembayaran_tukang' => ['tanggal', 'id_tukang', 'nama_pekerjaan', 'nominal', 'keterangan', 'bukti_bayar', 'bukti_bayar_original_name', 'bukti_bayar_extension'],
            'jasa_custom' => ['id_setting_proyek', 'nama_jasa', 'satuan', 'harga_satuan', 'keterangan'],
            'master_svg' => ['id_lokasi', 'header_xml', 'header_svg', 'polygon_svg', 'path_svg', 'footer_svg'],
        ] as $name => $columns) {
            Schema::create($name, function (Blueprint $table) use ($name, $columns) {
                $table->id();
                foreach ($columns as $column) {
                    str_starts_with($column, 'id_') || in_array($column, ['jumlah_bayar', 'nominal', 'harga_satuan'])
                        ? $table->integer($column)->nullable() : $table->text($column)->nullable();
                }
                if ($name === 'jasa_custom') {
                    $table->timestamps();
                }
            });
        }
        Schema::table('kavling_peta', function (Blueprint $table) {
            foreach (['jenis_map', 'map', 'matrik'] as $column) {
                $table->text($column)->nullable();
            }
        });
        foreach (['siteplan.index', 'monitoring-pembangunan.index', 'pembayaran-jasa.index', 'pembayaran-tukang.index'] as $route) {
            $id = DB::table('menu_proyek')->insertGetId(['url' => $route, 'title' => $route]);
            DB::table('hak_akses_proyek')->insert(['id_user' => 1, 'id_menu' => $id, 'lihat' => 1, 'tambah' => 1, 'edit' => 1, 'hapus' => 1]);
        }
        $id = DB::table('menu_proyek')->insertGetId(['url' => '#', 'title' => 'Pengaturan']);
        DB::table('hak_akses_proyek')->insert(['id_user' => 1, 'id_menu' => $id, 'lihat' => 1, 'tambah' => 0, 'edit' => 0, 'hapus' => 0]);
        (require database_path('migrations/2026_12_01_000003_add_proyek_module_menus.php'))->up();
        DB::table('setting_proyek')->insert(['id' => 1, 'id_lokasi' => 10, 'id_kavling' => 20, 'id_master_project' => 1, 'id_tukang' => 1, 'status' => 2]);
        DB::table('master_project_detail')->insert([
            ['id' => 1, 'id_master_project' => 1, 'id_master_project_pekerjaan' => 1, 'tipe' => 'material', 'id_barang' => 1, 'nama_item' => 'Semen', 'satuan' => 'Sak', 'qty' => 4, 'harga_satuan' => 50000, 'sub_total' => 200000],
            ['id' => 2, 'id_master_project' => 1, 'id_master_project_pekerjaan' => 1, 'tipe' => 'jasa', 'id_barang' => null, 'nama_item' => 'Jasa Pondasi', 'satuan' => 'Paket', 'qty' => 1, 'harga_satuan' => 100000, 'sub_total' => 100000],
        ]);
        DB::table('kavling_peta')->where('id', 20)->update(['jenis_map' => 'polygon', 'map' => '0,0 10,0 10,10']);
        DB::table('master_svg')->insert([
            'id_lokasi' => 10, 'header_svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100">',
            'polygon_svg' => '<polygon points="[[1]]" fill="[[2]]"/><text>[[4]]</text>', 'footer_svg' => '</svg>',
        ]);
        Http::preventStrayRequests();
    }

    public function test_project_module_pages_and_navigation(): void
    {
        $this->get(route('modul.proyek'))->assertRedirect(route('proyek.siteplan.index'));
        foreach (['siteplan', 'monitoring-pembangunan', 'pembayaran-jasa', 'pembayaran-tukang', 'tukang', 'master-project', 'setting-proyek'] as $key) {
            $this->get(route('proyek.' . $key . '.index'))->assertOk()->assertSessionHas('active_module', 'proyek');
            if ($key !== 'siteplan') {
                $this->getJson(route('proyek.' . $key . '.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonMissingPath('error');
            }
        }
        $response = $this->get(route('proyek.master-project.pekerjaan.index', 1))->assertOk()->assertSee('Data Jasa');
        $response->assertSee('href="' . route('proyek.master-project.index') . '" class="nav-link active"', false);
        $response->assertSee('href="' . route('proyek.siteplan.index') . '" class="nav-link "', false);
        $this->get(route('proyek.master-project.jasa', 1))->assertOk()->assertSee('Jasa Pondasi');
        $this->get(route('proyek.master-project.material', 1))->assertOk()->assertSee('Semen');
        $this->get(route('proyek.pembayaran-jasa.show-setting', 1))->assertOk()->assertSee('Jasa Pondasi');
        $this->get(route('proyek.monitoring-pembangunan.detail', 1))->assertOk()->assertSee('A-01');
    }

    public function test_siteplan_uses_project_status_and_local_exports(): void
    {
        $this->getJson(route('proyek.siteplan.show', 20))->assertOk()
            ->assertJsonPath('data.setting_proyek.status', 2)->assertJsonPath('data.lokasi.id', 10);
        $this->get(route('proyek.siteplan.index'))->assertOk()->assertSee('#ff9800')->assertSee('A-01');
        foreach (['jpg', 'pdf'] as $format) {
            $this->get(route('proyek.siteplan.cetak.' . $format, 10))->assertOk()
                ->assertViewHas('svgContent', fn ($svg) => str_contains($svg, 'fill="#ff9800"') && str_contains($svg, 'A-01'));
        }
        $this->get(route('proyek.siteplan.cetak.jpg', 999))->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_project_and_material_settings_share_data(): void
    {
        $this->putJson(route('proyek.master-project.jasa.update', 1), [
            'nama_item' => ['Jasa Pondasi'], 'satuan' => ['Paket'], 'qty' => ['2'], 'harga_satuan' => ['100.000'],
        ])->assertOk();
        $this->assertDatabaseHas('master_project_detail', ['tipe' => 'jasa', 'sub_total' => 200000]);
        $this->getJson(route('proyek.setting-proyek.units-by-lokasi', 10))->assertOk()->assertJsonPath('0.id_kavling', 20);
        $this->putJson(route('proyek.setting-proyek.update', 1), [
            'id_lokasi' => 10, 'id_kavling' => 20, 'id_master_project' => 1, 'status_proyek' => 3,
        ])->assertOk();
        $this->getJson(route('setting-proyek.edit', 1))->assertOk()->assertJsonPath('data.status', 3);
    }

    public function test_service_payment_limits_edit_delete_and_monitoring(): void
    {
        $payload = ['id_setting_proyek' => 1, 'id_master_project_detail' => 2, 'id_tukang' => 1, 'tanggal_pembayaran' => '2026-12-01', 'jumlah_bayar' => '40.000'];
        $this->postJson(route('proyek.pembayaran-jasa.store'), $payload)->assertOk();
        $this->getJson(route('proyek.pembayaran-jasa.summary', 1))->assertOk()->assertJsonPath('data.total_bayar_raw', 40000)->assertJsonPath('data.sisa_bayar_raw', 60000);
        $this->postJson(route('proyek.pembayaran-jasa.store'), array_replace($payload, ['jumlah_bayar' => '60.001']))->assertUnprocessable();
        $this->get(route('proyek.pembayaran-jasa.nota', 1))->assertOk()->assertSee('Jasa Pondasi');
        $this->getJson(route('proyek.pembayaran-jasa.history', 1))->assertOk()->assertJsonCount(1, 'payments');
        $this->getJson(route('proyek.pembayaran-jasa.service-summary', ['setting' => 1, 'detail' => 2]))->assertOk()->assertJsonPath('data.total_bayar_raw', 40000);
        $this->putJson(route('proyek.pembayaran-jasa.update', 1), array_replace($payload, ['jumlah_bayar' => '50.000']))->assertOk();
        $this->getJson(route('proyek.monitoring-pembangunan.index'), ['X-Requested-With' => 'XMLHttpRequest'])->assertOk()->assertJsonPath('data.0.realisasi_jasa_persen', '50%');
        $this->deleteJson(route('proyek.pembayaran-jasa.destroy', 1))->assertOk();
        $this->assertDatabaseCount('pembayaran_jasa', 0);
    }

    public function test_worker_payment_crud_and_pdf_receipt(): void
    {
        $payload = ['tanggal' => '2026-12-01', 'id_tukang' => 1, 'nama_pekerjaan' => 'Pondasi', 'nominal' => '250.000'];
        $this->postJson(route('proyek.pembayaran-tukang.store'), $payload)->assertOk();
        $this->assertDatabaseHas('pembayaran_tukang', ['nominal' => 250000]);
        $this->getJson(route('proyek.pembayaran-tukang.edit', 1))->assertOk();
        $pdf = $this->get(route('proyek.pembayaran-tukang.nota', 1))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->putJson(route('proyek.pembayaran-tukang.update', 1), array_replace($payload, ['nominal' => '300.000']))->assertOk();
        $this->deleteJson(route('proyek.pembayaran-tukang.destroy', 1))->assertOk();
        $this->assertDatabaseCount('pembayaran_tukang', 0);
    }

    public function test_project_permissions_and_application_settings_are_separate(): void
    {
        $this->assertDatabaseCount('menu', 25);
        $this->assertDatabaseMissing('hak_akses', ['id_user' => 2]);
        DB::table('hak_akses')->whereIn('id_menu', DB::table('menu')->where('kategori', 'proyek')->select('id'))->update(['tambah' => 0, 'edit' => 0, 'hapus' => 0]);
        $this->postJson(route('proyek.pembayaran-tukang.store'), [])->assertForbidden();
        $this->putJson(route('proyek.master-project.update', 1), [])->assertForbidden();
        $this->deleteJson(route('proyek.pembayaran-jasa.destroy', 1))->assertForbidden();
        $user = new User;
        $user->id = 2;
        $this->actingAs($user)->get(route('modul.proyek'))->assertForbidden();
        $this->get(route('proyek.siteplan.index'))->assertForbidden();
    }

    public function test_monitoring_reads_material_realization_for_units_and_non_unit_projects(): void
    {
        DB::table('barang_keluar')->insert(['id' => 1, 'tanggal' => '2026-12-01', 'id_kavling' => 20, 'id_lokasi' => 10]);
        DB::table('barang_keluar_detail')->insert(['id_barang_keluar' => 1, 'id_barang' => 1, 'jumlah' => 2]);
        $this->getJson(route('proyek.monitoring-pembangunan.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonPath('data.0.realisasi_bahan_persen', '50%');
        $this->get(route('proyek.monitoring-pembangunan.detail', 1))->assertOk()
            ->assertViewHas('detailData', fn ($data) => $data['totals']['realisasi_sub_total'] === 100000);
        $this->getJson(route('proyek.siteplan.show', 20))->assertOk()->assertJsonPath('monitoring_items.0.realisasi', '2');

        DB::table('master_project')->insert(['id' => 2, 'jenis_proyek' => 'Saluran', 'jenis_pekerjaan' => 'non_unit']);
        DB::table('master_project_detail')->insert(['id_master_project' => 2, 'tipe' => 'material', 'id_barang' => 1, 'nama_item' => 'Semen', 'qty' => 4, 'harga_satuan' => 50000, 'sub_total' => 200000]);
        DB::table('barang_keluar')->insert(['id' => 2, 'tanggal' => '2026-12-01', 'id_project' => 2, 'id_lokasi' => 10]);
        DB::table('barang_keluar_detail')->insert(['id_barang_keluar' => 2, 'id_barang' => 1, 'jumlah' => 1]);
        $this->getJson(route('proyek.monitoring-pembangunan.index', ['mode' => 'non-unit']), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonPath('data.0.realisasi_bahan_persen', '25%');
        $this->get(route('proyek.monitoring-pembangunan.non-unit.detail', 2))->assertOk()->assertSee('Saluran');
    }
}
