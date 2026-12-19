<?php

namespace App\Support;

class SprMoney
{
    public static function words(int $value): string
    {
        if ($value < 0) {
            return 'Minus ' . self::words(-$value);
        }
        $small = ['Nol', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
        if ($value < 12) {
            return $small[$value];
        }
        if ($value < 20) {
            return self::words($value - 10) . ' Belas';
        }
        foreach ([1000000000000 => 'Triliun', 1000000000 => 'Miliar', 1000000 => 'Juta', 1000 => 'Ribu', 100 => 'Ratus', 10 => 'Puluh'] as $scale => $name) {
            if ($value >= $scale) {
                $prefix = $scale === 100 && $value < 200 ? 'Seratus'
                    : ($scale === 1000 && $value < 2000 ? 'Seribu' : self::words(intdiv($value, $scale)) . ' ' . $name);
                return $prefix . ($value % $scale ? ' ' . self::words($value % $scale) : '');
            }
        }
    }

    public static function format(?int $value): string
    {
        $value ??= 0;
        return 'Rp. ' . number_format($value, 0, '.', ',') . ',- (' . self::words($value) . ' Rupiah)';
    }
}
