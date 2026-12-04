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
            'konfigurasi' => [],
            'konfigurasi_media' => ['jenis_data', 'stt_aktif'],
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
        $this->postJson(route('sppr.store'), [])->assertUnprocessable()->assertJsonValidationErrors('id_customer');
        $payload = [
            'id_customer' => 1, 'nama' => 'Pelanggan SPR', 'alamat' => 'Sukabumi', 'nik' => '123',
            'no_telp' => '0812345', 'luas_bangunan' => 36, 'luas_tanah' => 60, 'blok' => 'A', 'no' => '1',
            'harga_jual' => 200000000, 'asumsi_plafon_kpr' => 150000000, 'biaya_surat_surat' => 0,
            'peningkatan_mutu' => 0, 'jumlah_booking_fee' => 1000000, 'cicilan_per_bulan' => 2000000,
        ];
        $this->postJson(route('sppr.store'), $payload)->assertOk()->assertJsonPath('status', 'success');
        $id = SPPR::firstOrFail()->id;
        $payload['nama'] = 'Nama diperbarui';
        $this->putJson(route('sppr.update', $id), $payload)->assertOk();
        $this->assertDatabaseHas('sppr', ['id' => $id, 'nama' => 'Nama diperbarui', 'total_yang_harus_dibayar' => 5000000]);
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
        $this->putJson(route('sppr.update', $spr->id), $data)->assertOk();
        $this->assertDatabaseHas('pengajuan_hold', ['id' => 1, 'stt_reg' => 1]);
        $this->assertDatabaseCount('customer', 1);
        $this->get(route('sppr.create', ['booking_id' => 999]))->assertSessionHasErrors('booking_id');
    }
}
