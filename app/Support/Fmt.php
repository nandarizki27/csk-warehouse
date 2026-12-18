<?php

namespace App\Support;

use Carbon\Carbon;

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

    /** Normalisasi input nominal: "3.000.000" / "Rp 50.000" -> "3000000". Non-string dibiarkan. */
    public static function digits(mixed $v): mixed
    {
        return is_string($v) ? preg_replace('/\D/', '', $v) : $v;
    }

    /** Rentang tanggal bisnis WIB [from 00:00, to 23:59:59] dalam UTC (kolom waktu POS disimpan UTC). */
    public static function utcRange(string $from, string $to): array
    {
        return [
            Carbon::parse($from, self::TZ)->startOfDay()->utc(),
            Carbon::parse($to, self::TZ)->endOfDay()->utc(),
        ];
    }
}
