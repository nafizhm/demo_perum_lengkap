<?php

namespace Tests\Feature;

use App\Http\Controllers\Transaksi\AccBankController;
use App\Http\Controllers\Transaksi\AkadController;
use App\Http\Controllers\Transaksi\WawancaraController;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AkadSp3kTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        foreach ([
            'menu' => ['route_name'],
            'customer' => ['nama_lengkap', 'jenis_pembelian', 'id_lokasi', 'id_kavling', 'id_status_progres'],
            'lokasi_kavling' => ['nama_kavling'],
            'kavling_peta' => ['kode_kavling'],
            'akad' => ['tgl_akad', 'kode_akad', 'keterangan'],
            'detail_akad' => ['id_customer', 'id_akad', 'status'],
            'wawancara' => ['id_customer', 'id_bank_kpr', 'status', 'tanggal_masuk_bank'],
            'wawancara_sp3k' => ['id_wawancara', 'id_bank_kpr', 'acc_plafon', 'tenor', 'angsuran_per_bulan',
                'id_notaris', 'tgl_terbit_sp3k', 'tgl_expired', 'no_sp3k', 'lampiran', 'catatan_acc', 'status'],
            'hak_akses' => ['id_user', 'id_menu', 'edit', 'tambah', 'hapus'],
            'log_aktivitas_pengguna' => ['id_user', 'user_name', 'aktivitas'],
        ] as $name => $fields) {
            Schema::create($name, function (Blueprint $table) use ($fields) {
                $table->id();
                foreach ($fields as $field) $table->string($field)->nullable();
            });
        }
        DB::table('lokasi_kavling')->insert(['id' => 1, 'nama_kavling' => 'Perumahan Contoh']);
        DB::table('kavling_peta')->insert(['id' => 1, 'kode_kavling' => 'A1-02']);
        DB::table('customer')->insert(['id' => 1, 'nama_lengkap' => 'Customer Contoh', 'jenis_pembelian' => 'KPR', 'id_lokasi' => 1, 'id_kavling' => 1]);
        DB::table('akad')->insert(['id' => 1, 'tgl_akad' => '2026-12-15']);
        DB::table('detail_akad')->insert(['id_customer' => 1, 'id_akad' => 1, 'status' => 2]);
        DB::table('wawancara')->insert(['id' => 1, 'id_customer' => 1, 'status' => 1, 'tanggal_masuk_bank' => '2026-12-01']);
        Route::get('/_test/akad-sp3k', [AkadController::class, 'index'])->name('test.akad-sp3k');
        Route::post('/_test/sp3k/{id}', [WawancaraController::class, 'simpanSp3k']);
        Route::put('/_test/sp3k/{id}', [AccBankController::class, 'update']);
    }

    public function test_akad_uses_latest_sp3k_even_after_expiration(): void
    {
        DB::table('wawancara_sp3k')->insert([
            ['id_wawancara' => 1, 'tenor' => 180, 'angsuran_per_bulan' => 900000, 'status' => 2, 'lampiran' => 'lama.pdf'],
            ['id_wawancara' => 1, 'tenor' => 240, 'angsuran_per_bulan' => 1099000, 'status' => 2, 'lampiran' => 'terbaru.pdf'],
        ]);
        $view = app(AkadController::class)->statistik();
        $this->assertSame('admin.transaksi.akad.statistik', $view->name());
        $customers = $view->getData()['customers'];
        $this->assertCount(1, $customers);
        $customer = $customers->first();
        $this->assertSame('Customer Contoh', $customer->nama_lengkap);
        $this->assertSame('Perumahan Contoh', $customer->lokasi->nama_kavling);
        $this->assertSame('A1-02', $customer->kavling->kode_kavling);
        $this->assertSame('2026-12-15', $customer->tanggal_akad);
        $this->assertSame('KPR', $customer->jenis_pembelian);
        $this->assertEquals(1099000, $customer->sp3kTerakhir->angsuran_per_bulan);
        $this->assertEquals(240, $customer->sp3kTerakhir->tenor);
        $this->assertSame('terbaru.pdf', $customer->sp3kTerakhir->lampiran);
    }

    public function test_missing_sp3k_does_not_invent_payment_values(): void
    {
        $customer = app(AkadController::class)->statistik()->getData()['customers']->first();
        $this->assertNull($customer->sp3kTerakhir);
        $this->getJson('/_test/akad-sp3k', ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()->assertJsonPath('data.0.total_akad', 1)->assertJsonPath('data.0.jumlah_hadir', 1)
            ->assertJsonMissingPath('data.0.angsuran_per_bulan');
    }

    public function test_sp3k_stores_formatted_installment_and_months(): void
    {
        try {
            $this->postJson('/_test/sp3k/1', [
                'acc_plafon' => '164.350.000', 'tenor' => '240', 'angsuran_per_bulan' => '1.099.000',
                'tgl_terbit_sp3k' => '2026-12-15', 'no_sp3k' => 'SP3K-TEST', 'id_notaris' => 1,
                'lampiran' => UploadedFile::fake()->create('test.pdf', 10, 'application/pdf'),
            ])->assertOk()->assertJsonPath('success', true);
            $this->assertDatabaseHas('wawancara_sp3k', ['tenor' => 240, 'angsuran_per_bulan' => 1099000]);
        } finally {
            $filename = DB::table('wawancara_sp3k')->value('lampiran');
            if ($filename && is_file(public_path('assets/SP3K/' . $filename))) unlink(public_path('assets/SP3K/' . $filename));
        }
    }

    public function test_sp3k_rejects_invalid_months_and_installments(): void
    {
        $this->postJson('/_test/sp3k/1', ['tenor' => -1, 'angsuran_per_bulan' => 'abc'])
            ->assertUnprocessable()->assertJsonValidationErrors(['tenor', 'angsuran_per_bulan']);
        $this->postJson('/_test/sp3k/1', ['tenor' => 240])
            ->assertUnprocessable()->assertJsonValidationErrors('angsuran_per_bulan');
    }

    public function test_old_sp3k_can_only_be_completed_with_edit_permission(): void
    {
        DB::table('wawancara_sp3k')->insert(['id' => 1, 'id_wawancara' => 1, 'tenor' => 240]);
        $this->putJson('/_test/sp3k/1', ['tenor' => 240, 'angsuran_per_bulan' => 1099000])->assertForbidden();
        DB::table('menu')->insert(['id' => 1, 'route_name' => 'acc-bank.index']);
        DB::table('hak_akses')->insert(['id_user' => 1, 'id_menu' => 1, 'edit' => 1]);
        $user = new User;
        $user->forceFill(['id' => 1, 'username' => 'test']);
        $this->actingAs($user)->put('/_test/sp3k/1', ['tenor' => 240, 'angsuran_per_bulan' => '1.099.000'])
            ->assertRedirect(route('acc-bank.show', 1));
        $this->assertDatabaseHas('wawancara_sp3k', ['id' => 1, 'tenor' => 240, 'angsuran_per_bulan' => 1099000]);
    }

    public function test_migration_converts_existing_years_to_months(): void
    {
        Schema::table('wawancara_sp3k', fn (Blueprint $table) => $table->dropColumn('angsuran_per_bulan'));
        DB::table('wawancara_sp3k')->insert(['id' => 1, 'tenor' => 20]);
        $migration = require database_path('migrations/2026_12_23_000001_add_angsuran_and_convert_sp3k_tenor_to_months.php');
        $migration->up();
        $this->assertDatabaseHas('wawancara_sp3k', ['id' => 1, 'tenor' => 240, 'angsuran_per_bulan' => null]);
    }
}
