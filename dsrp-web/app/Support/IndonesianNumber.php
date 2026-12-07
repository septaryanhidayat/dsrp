<?php

namespace App\Support;

final class IndonesianNumber
{
    public static function terbilang(int $nilai): string
    {
        $nilai = abs($nilai);
        if ($nilai === 0) {
            return 'Nol';
        }

        return trim(self::convert($nilai));
    }

    private static function convert(int $nilai): string
    {
        $huruf = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

        if ($nilai < 12) {
            return ' ' . $huruf[$nilai];
        }
        if ($nilai < 20) {
            return self::convert($nilai - 10) . ' Belas';
        }
        if ($nilai < 100) {
            return self::convert(intdiv($nilai, 10)) . ' Puluh' . self::convert($nilai % 10);
        }
        if ($nilai < 200) {
            return ' Seratus' . self::convert($nilai - 100);
        }
        if ($nilai < 1000) {
            return self::convert(intdiv($nilai, 100)) . ' Ratus' . self::convert($nilai % 100);
        }
        if ($nilai < 2000) {
            return ' Seribu' . self::convert($nilai - 1000);
        }
        if ($nilai < 1000000) {
            return self::convert(intdiv($nilai, 1000)) . ' Ribu' . self::convert($nilai % 1000);
        }
        if ($nilai < 1000000000) {
            return self::convert(intdiv($nilai, 1000000)) . ' Juta' . self::convert($nilai % 1000000);
        }

        return self::convert(intdiv($nilai, 1000000000)) . ' Milyar' . self::convert($nilai % 1000000000);
    }
}
