<?php

namespace App\Services;

use App\Models\BarangMasuk;
use App\Models\HutangSupplier;

class HutangSupplierService
{
    public function sync(BarangMasuk $receipt): void
    {
        $paid = (int) $receipt->pembayaran()->sum('jumlah_bayar');
        HutangSupplier::updateOrCreate(['id_barang_masuk' => $receipt->id], [
            'id_supplier' => $receipt->id_supplier,
            'tanggal' => $receipt->tanggal,
            'nominal' => (int) $receipt->total_harga,
            'terbayar' => $paid,
            'sisa_bayar' => max(0, (int) $receipt->total_harga - $paid),
        ]);
    }
}
