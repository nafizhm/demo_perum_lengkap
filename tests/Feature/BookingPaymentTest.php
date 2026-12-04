<?php

namespace Tests\Feature;

use App\Support\BookingPayment;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BookingPaymentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('metode_bayar', function (Blueprint $table) { $table->id(); $table->string('jenis_bayar'); });
        Schema::create('bank', function (Blueprint $table) { $table->id(); $table->string('nama'); });
        DB::table('metode_bayar')->insert([['id' => 1, 'jenis_bayar' => 'CASH'], ['id' => 2, 'jenis_bayar' => 'TRANSFER']]);
        DB::table('bank')->insert([['id' => 9, 'nama' => 'PATTY CASH'], ['id' => 10, 'nama' => 'GIRO BRI']]);
    }

    public function test_cash_forces_petty_cash_and_transfer_keeps_bank(): void
    {
        $request = Request::create('/', 'POST', ['id_metode_bayar' => 1, 'id_bank' => 10]);
        BookingPayment::normalize($request);
        $this->assertSame(9, $request->id_bank);
        $request = Request::create('/', 'POST', ['id_metode_bayar' => 2, 'id_bank' => 10]);
        BookingPayment::normalize($request);
        $this->assertSame(10, $request->id_bank);
    }

    public function test_transfer_rejects_petty_cash(): void
    {
        $this->expectException(ValidationException::class);
        BookingPayment::normalize(Request::create('/', 'POST', ['id_metode_bayar' => 2, 'id_bank' => 9]));
    }

    public function test_cash_without_petty_cash_is_rejected(): void
    {
        DB::table('bank')->where('id', 9)->delete();
        $this->expectException(ValidationException::class);
        BookingPayment::normalize(Request::create('/', 'POST', ['id_metode_bayar' => 1]));
    }

    public function test_single_emergency_contact_has_matching_fields_and_values(): void
    {
        $data = new \App\Models\PengajuanHold(['kontak_darurat_1' => '08123', 'nama_pemilik_kontak_darurat_1' => 'Ibu']);
        $html = view('shared.emergency-contact-single', compact('data'))->render();
        $this->assertStringContainsString('value="08123"', $html);
        $this->assertStringContainsString('value="Ibu"', $html);
        $this->assertStringNotContainsString('kontak_darurat_2', $html);
    }
}
