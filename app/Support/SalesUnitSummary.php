<?php

namespace App\Support;

use App\Models\KavlingPeta;
use App\Models\LokasiKavling;

class SalesUnitSummary
{
    public static function metrics(): array
    {
        $sold = KavlingPeta::whereHas('customer.akadDetail', fn ($query) => $query->where('status', 2));
        $total = KavlingPeta::count();
        $soldCount = (clone $sold)->count();
        $process = KavlingPeta::whereNotIn('kavling_peta.id', $sold->select('kavling_peta.id'))
            ->where(fn ($query) => $query->whereHas('activeBookings')->orWhereHas('customer'))
            ->count();

        return [
            'jumlah_project' => LokasiKavling::count(),
            'total_unit' => $total,
            'unit_proses' => $process,
            'unit_terjual' => $soldCount,
            'unit_ready' => $total - $process - $soldCount,
        ];
    }
}
