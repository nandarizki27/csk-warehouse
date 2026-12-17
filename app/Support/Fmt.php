<?php

namespace App\Support;

/** Helper format tampilan (rupiah, kg, tanggal bisnis WIB). */
class Fmt
{
    public const TZ = 'Asia/Jakarta';

    public static function rp(int|float|null $v): string
    {
        return 'Rp'.number_format((float) $v, 0, ',', '.');
    }

    public static function kg(int|float|string|null $v): string
    {
        $s = number_format((float) $v, 2, ',', '.');

        return rtrim(rtrim($s, '0'), ',').' kg';
    }

    /** Tanggal bisnis hari ini menurut WIB (app timezone tetap UTC). */
    public static function today(): string
    {
        return now(self::TZ)->toDateString();
    }
}
