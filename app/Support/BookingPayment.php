<?php

namespace App\Support;

use App\Models\Bank;
use App\Models\MetodeBayar;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BookingPayment
{
    public static function isPettyCash(?string $name): bool
    {
        return in_array(strtolower(preg_replace('/[^a-z]/i', '', $name ?? '')), ['pettycash', 'pattycash'], true);
    }

    public static function normalize(Request $request): void
    {
        $request->validate(['id_metode_bayar' => 'nullable|integer|exists:metode_bayar,id', 'id_bank' => 'nullable|integer']);
        if (! $request->filled('id_metode_bayar')) { return; }
        $method = MetodeBayar::find($request->id_metode_bayar);
        if (! $method) { return; }
        $cash = in_array(strtoupper(trim($method->jenis_bayar ?? '')), ['CASH', 'TUNAI'], true);
        if ($cash) {
            $account = Bank::all()->first(fn ($bank) => self::isPettyCash($bank->nama));
            if (! $account) {
                throw ValidationException::withMessages(['id_bank' => 'Rekening Petty Cash belum tersedia. Tambahkan melalui Bank Transaksi.']);
            }
            $request->merge(['id_bank' => $account->id]);
        } elseif ($request->filled('id_bank') && self::isPettyCash(Bank::find($request->id_bank)?->nama)) {
            throw ValidationException::withMessages(['id_bank' => 'Pilih rekening bank untuk pembayaran non-cash.']);
        }
    }
}
