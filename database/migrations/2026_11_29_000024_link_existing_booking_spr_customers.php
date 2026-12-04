<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            foreach (DB::table('sppr')->whereNull('id_customer')->whereNotNull('id_booking')->get() as $spr) {
                $booking = DB::table('pengajuan_hold')->where('id', $spr->id_booking)->where('stt_reg', 2)->first();
                if (! $booking) { continue; }
                $customer = DB::table('customer')->where('id_kavling', $booking->id_kavling)->where('nik', $booking->nik)
                    ->where(fn ($query) => $query->where('stt_arsip', 0)->orWhereNull('stt_arsip'))->value('id');
                if ($customer) { DB::table('sppr')->where('id', $spr->id)->update(['id_customer' => $customer]); }
            }
        });
    }

    public function down(): void
    {
        // Hubungan pelanggan yang valid dipertahankan.
    }
};
