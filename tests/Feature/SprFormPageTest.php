<?php

namespace Tests\Feature;

use App\Models\SPPR;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SprFormPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            'customer' => ['nama_lengkap', 'nik'],
            'marketing_offline' => ['nama_marketing'],
            'lokasi_kavling' => ['nama_kavling'],
            'konfigurasi' => [],
            'konfigurasi_media' => ['jenis_data', 'stt_aktif', 'nama_file'],
            'menu' => ['route_name', 'id_parent', 'urutan', 'kategori'],
            'hak_akses' => ['id_user', 'id_menu', 'lihat', 'tambah', 'edit', 'hapus'],
            'log_aktivitas_pengguna' => ['id_user', 'user_name', 'aktivitas'],
        ] as $name => $fields) {
            Schema::create($name, function (Blueprint $table) use ($fields) {
                $table->id();
                foreach ($fields as $field) { $table->string($field)->nullable(); }
            });
        }
        Schema::create('sppr', function (Blueprint $table) {
            $table->id();
            foreach ((new SPPR)->getFillable() as $field) { $table->text($field)->nullable(); }
            $table->timestamps();
        });
        Schema::create('persyaratan_legal', function (Blueprint $table) {
            $table->id();
            $table->integer('id_customer')->nullable();
            $table->date('tanggal_penyerahan')->nullable();
            $table->string('petugas_penerima')->nullable();
        });
        DB::table('customer')->insert(['id' => 1, 'nama_lengkap' => 'Pelanggan SPR', 'nik' => '123']);
        DB::table('marketing_offline')->insert(['id' => 1, 'nama_marketing' => 'Marketing SPR']);
        DB::table('lokasi_kavling')->insert(['id' => 1, 'nama_kavling' => 'Green Anugerah Regency 3']);
        DB::table('menu')->insert(['id' => 1, 'route_name' => 'sppr.index']);
        DB::table('hak_akses')->insert(['id_user' => 1, 'id_menu' => 1, 'lihat' => 1, 'tambah' => 1, 'edit' => 1, 'hapus' => 1]);
        $user = new User;
        $user->id = 1;
        $user->username = 'tester';
        $this->actingAs($user);
    }

    public function test_create_and_edit_are_standalone_pages(): void
    {
        $this->get(route('sppr.index'))->assertOk()->assertSee(route('sppr.create'), false)
            ->assertDontSee('id="modalForm"', false);
        $this->get(route('sppr.create'))->assertOk()->assertViewIs('admin.transaksi.sppr.form')
            ->assertSee('Tambah SPR')->assertSee('Pelanggan SPR')->assertDontSee('id="modalForm"', false);
        $spr = SPPR::create(['id_customer' => 1, 'nama' => 'Nama tersimpan', 'no_sppr' => '015', 'harga_jual' => 0]);
        $this->get(route('sppr.edit', $spr->id))->assertOk()->assertViewIs('admin.transaksi.sppr.form')
            ->assertViewHas('sppr', fn ($item) => $item->id === $spr->id)
            ->assertSee('Edit SPR')->assertSee('Nama tersimpan')->assertDontSee('id="modalForm"', false);
        $this->get(route('sppr.edit', 999))->assertNotFound();
    }

    public function test_form_save_keeps_validation_and_persists_updates(): void
    {
        DB::table('konfigurasi_media')->insert(['jenis_data' => 'Logo Aplikasi', 'stt_aktif' => 1, 'nama_file' => 'logo-aplikasi.png']);
        $this->postJson(route('sppr.store'), [])->assertUnprocessable()->assertJsonValidationErrors('id_customer');
        $payload = [
            'id_customer' => 1, 'nama' => 'Pelanggan SPR', 'alamat' => 'Sukabumi', 'nik' => '123',
            'no_telp' => '0812345', 'luas_bangunan' => 36, 'luas_tanah' => 60, 'blok' => 'A', 'no' => '1',
            'harga_jual' => 200000000, 'asumsi_plafon_kpr' => 150000000, 'biaya_surat_surat' => 0,
            'peningkatan_mutu' => 0, 'jumlah_booking_fee' => 1000000, 'cicilan_per_bulan' => 2000000,
            'id_lokasi' => 1, 'type_luas_tanah' => '36 / 91 M²', 'tahun_pembangunan' => 2026,
            'id_rumah' => 'KDI0410052025T001J114', 'uang_muka_user' => 4650000, 'sb_um' => 4000000,
        ];
        $this->postJson(route('sppr.store'), $payload)->assertOk()->assertJsonPath('status', 'success');
        $id = SPPR::firstOrFail()->id;
         $this->get(route('sppr.cetak', $id))->assertOk()
            ->assertSee('Green Anugerah Regency 3')->assertSee('36 / 91 M²')
            ->assertSee('KDI0410052025T001J114')->assertSee('Empat Juta Enam Ratus Lima Puluh Ribu Rupiah')
            ->assertSee('Kendari,')->assertSee('config_media/logo-aplikasi.png');
        $payload['nama'] = 'Nama diperbarui';
        $this->putJson(route('sppr.update', $id), $payload)->assertOk();
        $this->assertDatabaseHas('sppr', ['id' => $id, 'nama' => 'Nama diperbarui', 'total_yang_harus_dibayar' => 5000000]);
    }

    public function test_customer_cannot_create_another_spr_until_existing_spr_is_deleted(): void
    {
        $data = [
            'id_customer' => 1, 'nama' => 'Pelanggan SPR', 'alamat' => 'Alamat', 'no_telp' => '08123456789',
            'luas_bangunan' => 36, 'luas_tanah' => 60, 'blok' => 'A', 'no' => '1',
            'harga_jual' => 162000000, 'asumsi_plafon_kpr' => 150000000,
            'biaya_surat_surat' => 0, 'peningkatan_mutu' => 0, 'jumlah_booking_fee' => 0, 'cicilan_per_bulan' => 0,
        ];
        $this->postJson(route('sppr.store'), $data)->assertOk();
        $spr = SPPR::firstOrFail();
        $this->get(route('sppr.create'))->assertOk()->assertViewHas('customerList', fn ($customers) => $customers->isEmpty());
        $this->postJson(route('sppr.store'), $data)->assertUnprocessable()
            ->assertJsonValidationErrors('id_customer');
        $this->assertDatabaseCount('sppr', 1);
        $this->get(route('sppr.edit', $spr->id))->assertOk()->assertSee('Pelanggan SPR');
        $this->putJson(route('sppr.update', $spr->id), $data)->assertOk();
        DB::table('customer')->insert(['id' => 2, 'nama_lengkap' => 'Customer lain']);
        $other = SPPR::create(['id_customer' => 2, 'nama' => 'Customer lain']);
        $this->putJson(route('sppr.update', $other->id), $data)->assertUnprocessable()
            ->assertJsonValidationErrors('id_customer');
        $this->deleteJson(route('sppr.destroy', $spr->id))->assertOk();
        $this->get(route('sppr.create'))->assertOk()
            ->assertViewHas('customerList', fn ($customers) => $customers->contains('id', 1));
        $this->postJson(route('sppr.store'), $data)->assertOk();
        $this->assertSame(1, SPPR::where('id_customer', 1)->count());
    }

    public function test_spr_can_save_with_empty_hidden_nik_after_migration(): void
    {
        Schema::table('sppr', fn (Blueprint $table) => $table->string('nik', 20)->nullable(false)->change());
        $migration = require database_path('migrations/2026_12_18_000002_make_spr_nik_optional.php');
        $migration->up();
        $data = [
            'id_customer' => 1, 'nama' => 'Pemesan tanpa NIK', 'alamat' => 'Alamat pemesan',
            'nik' => '', 'no_telp' => '08123456789', 'luas_bangunan' => 0, 'luas_tanah' => 0,
            'blok' => 'A1', 'no' => '05', 'harga_jual' => 162000000, 'asumsi_plafon_kpr' => 150000000,
            'biaya_surat_surat' => 0, 'peningkatan_mutu' => 0, 'jumlah_booking_fee' => 0,
            'cicilan_per_bulan' => 0, 'id_lokasi' => 1, 'type_luas_tanah' => '36 / 60 M2',
            'tahun_pembangunan' => 2026, 'id_rumah' => '091231', 'uang_muka_user' => 4500000, 'sb_um' => 4000000,
        ];
        $this->postJson(route('sppr.store'), $data)->assertOk()->assertJsonPath('status', 'success');
        $spr = SPPR::firstOrFail();
        $this->assertNull($spr->nik);
        $this->putJson(route('sppr.update', $spr->id), $data)->assertOk();
        $this->assertDatabaseHas('sppr', ['id' => $spr->id, 'nik' => null, 'nama' => 'Pemesan tanpa NIK']);
    }

    public function test_word_uses_the_original_template_and_replaces_all_sample_values(): void
    {
        $spr = SPPR::create([
            'nama' => 'Budi & Siti', 'alamat' => 'Jalan <Mawar>', 'no_telp' => '08123456789',
            'id_lokasi' => 1, 'no_sppr' => '001/SPR-GAR3/XII/2026', 'blok' => 'J1', 'no' => '14',
            'type_luas_tanah' => '36 / 91 M²', 'tahun_pembangunan' => 2026,
            'id_rumah' => 'KDI0410052025T001J114', 'harga_jual' => 173000000,
            'uang_muka_user' => 4650000, 'sb_um' => 4000000, 'asumsi_plafon_kpr' => 164350000,
        ]);
        $response = $this->get(route('sppr.word', $spr->id))->assertOk()->assertDownload('SPR-' . $spr->id . '.docx');
        $path = $response->baseResponse->getFile()->getPathname();
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($path));
        $xml = $zip->getFromName('word/document.xml');
        $this->assertNotFalse(simplexml_load_string($xml));
        $this->assertStringContainsString('Budi &amp; Siti', $xml);
        $this->assertStringContainsString('Empat Juta Enam Ratus Lima Puluh Ribu Rupiah', $xml);
        $this->assertStringNotContainsString('${', $xml);
        $this->assertStringNotContainsString('Anjas Rifaldi', $xml);
        $this->assertStringNotContainsString('12 Desember 2026', $xml);
        $this->assertNotFalse($zip->getFromName('word/header1.xml'));
        $zip->close();
        unlink($path);
    }

    public function test_listing_exposes_new_columns_with_percentage_placeholders(): void
    {
        SPPR::create(['id_customer' => 1, 'id_marketing' => 1, 'nama' => 'Pelanggan SPR', 'blok' => 'A', 'no' => '12']);
        $response = $this->getJson(route('sppr.index'), ['X-Requested-With' => 'XMLHttpRequest']);
        $response->assertOk()->assertJsonPath('data.0.customer_nama', 'Pelanggan SPR')
            ->assertJsonPath('data.0.customer_lokasi', 'A - 12')
            ->assertJsonPath('data.0.status_spr', 'Pemberkasan')
            ->assertJsonPath('data.0.um_persen', '—')
            ->assertJsonPath('data.0.dok_persen', '—')
            ->assertJsonPath('data.0.pem_persen', '—')
            ->assertJsonPath('data.0.marketing_nama', 'Marketing SPR');
        DB::table('persyaratan_legal')->insert(['id_customer' => 1, 'tanggal_penyerahan' => '2026-11-29', 'petugas_penerima' => 'Petugas Bank']);
        $this->getJson(route('sppr.index'), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonPath('data.0.status_spr', 'Proses Bank');
    }

    public function test_booking_prefills_spr_and_can_save_without_a_customer(): void
    {
        Schema::create('pengajuan_hold', function (Blueprint $table) {
            $table->id();
            foreach ((new \App\Models\PengajuanHold)->getFillable() as $field) { $table->text($field)->nullable(); }
        });
        Schema::create('kavling_peta', function (Blueprint $table) {
            $table->id();
            foreach (['kode_kavling', 'luas_bangunan', 'luas_tanah', 'hrg_jual'] as $field) { $table->text($field)->nullable(); }
        });
        DB::table('kavling_peta')->insert(['id' => 1, 'kode_kavling' => 'B-12', 'luas_bangunan' => 36, 'luas_tanah' => 72, 'hrg_jual' => 200000000]);
        DB::table('pengajuan_hold')->insert([
            'id' => 1, 'nama_lengkap' => 'Booking Baru', 'nik' => '987', 'alamat_ktp' => 'Alamat Booking',
            'no_telp' => '081222', 'id_kavling' => 1, 'id_marketing' => 1, 'booking_fee' => 500000,
            'total_harga' => 200000000, 'stt_reg' => 1,
        ]);
        $response = $this->get(route('sppr.create', ['booking_id' => 1]));
        $response->assertOk()->assertViewHas('bookingData', fn ($data) =>
            $data['nama'] === 'Booking Baru' && $data['blok'] === 'B' && $data['no'] === '12' && (int) $data['jumlah_booking_fee'] === 500000);
        $data = $response->viewData('bookingData');
        $this->postJson(route('sppr.store'), $data)->assertOk();
        $spr = SPPR::firstOrFail();
        $this->assertNull($spr->id_customer);
        $this->assertEquals(1, $spr->id_booking);
        $this->postJson(route('sppr.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('id_booking');
        $this->get(route('sppr.create', ['booking_id' => 1]))->assertSessionHasErrors('id_booking');
        $this->assertDatabaseCount('sppr', 1);
        $this->putJson(route('sppr.update', $spr->id), $data)->assertOk();
        $this->assertDatabaseHas('pengajuan_hold', ['id' => 1, 'stt_reg' => 1]);
        $this->assertDatabaseCount('customer', 1);
        $this->get(route('sppr.create', ['booking_id' => 999]))->assertSessionHasErrors('booking_id');
    }
}
