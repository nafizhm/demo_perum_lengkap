<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\PersyaratanLegal;
use App\Models\Wawancara;

class BankHandover
{
    public function sync(PersyaratanLegal $documents): void
    {
        if (! $documents->tanggal_penyerahan || ! $documents->id_customer) { return; }
        $customer = Customer::lockForUpdate()->find($documents->id_customer);
        if (! $customer) { return; }
        $process = Wawancara::where('id_customer', $customer->id)->orderByDesc('id')->lockForUpdate()->first();
        if (! $process) {
            $process = new Wawancara([
                'id_customer' => $customer->id, 'status' => 1,
                'id_bank_kpr' => null, 'catatan_wawancara' => '',
            ]);
            $customer->update(['id_status_progres' => 7]);
        }
        $process->fill([
            'status' => (int) $process->status === 0 ? 1 : $process->status,
            'tanggal_masuk_bank' => $documents->tanggal_penyerahan,
            'petugas_bank' => $documents->petugas_penerima,
            'id_bank_kpr' => $documents->id_bank_kpr,
            'catatan_wawancara' => $documents->catatan_bank ?? '',
        ])->save();
    }
}
