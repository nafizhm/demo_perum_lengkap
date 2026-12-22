<?php

namespace Tests\Feature;

use App\Http\Controllers\Transaksi\WawancaraController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BankSubmissionTest extends TestCase
{
    public function test_acc_requires_bank_submission_before_processing_sp3k(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        Schema::create('wawancara', function (Blueprint $table) {
            $table->id();
            $table->integer('status')->default(1);
            $table->date('tanggal_masuk_bank')->nullable();
            $table->string('tanda_terima_bank')->nullable();
        });
        DB::table('wawancara')->insert(['id' => 1]);
        Route::post('/_test/bank-acc/{id}', [WawancaraController::class, 'simpanSp3k']);
        $this->postJson('/_test/bank-acc/1')->assertUnprocessable()
            ->assertJsonValidationErrors('tanggal_masuk_bank')
            ->assertJsonPath('errors.tanggal_masuk_bank.0', 'Berkas belum tercatat masuk bank. Catat penyerahan berkas melalui Monitoring Berkas Bank sebelum menyimpan SP3K.');

        DB::table('wawancara')->where('id', 1)->update(['status' => 2]);
        $this->postJson('/_test/bank-acc/1')->assertUnprocessable()
            ->assertJsonPath('errors.tanggal_masuk_bank.0', 'Proses wawancara sudah tidak aktif. Muat ulang halaman untuk melihat status terbaru.');
    }

    public function test_acc_accepts_handover_without_receipt_and_validates_sp3k_fields(): void
    {
        Schema::create('wawancara', function (Blueprint $table) {
            $table->id();
            $table->integer('status')->default(1);
            $table->date('tanggal_masuk_bank')->nullable();
        });
        DB::table('wawancara')->insert(['id' => 1, 'tanggal_masuk_bank' => '2026-11-29']);
        Route::post('/_test/bank-acc/{id}', [WawancaraController::class, 'simpanSp3k']);
        $this->postJson('/_test/bank-acc/1')->assertUnprocessable()
            ->assertJsonValidationErrors(['acc_plafon', 'no_sp3k', 'lampiran'])
            ->assertJsonMissingValidationErrors('tanggal_masuk_bank');
    }

    public function test_bank_submission_routes_require_authentication(): void
    {
        $this->get(route('wawancara.monitoring-bank'))->assertRedirect(route('login'));
        $this->get(route('wawancara.tanda-terima-bank', 1))->assertRedirect(route('login'));
    }
}
