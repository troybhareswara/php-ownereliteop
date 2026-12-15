<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

class Format
{
    public static function timezone(): string
    {
        return (string) config('app.display_timezone', 'Asia/Makassar');
    }

    public static function date(DateTimeInterface|string|null $date): string
    {
        if (! $date) {
            return '-';
        }

        return Carbon::parse($date)->setTimezone(self::timezone())->format('d/m/Y');
    }

    public static function dateTime(DateTimeInterface|string|null $date): string
    {
        if (! $date) {
            return '-';
        }

        return Carbon::parse($date)->setTimezone(self::timezone())->format('d/m/Y, H:i');
    }

    /**
     * Extract calendar YYYY-MM-DD without UTC+8 day-shift bug on midnight UTC dates.
     */
    public static function dateOnly(DateTimeInterface|string|null $date): ?string
    {
        if (! $date) {
            return null;
        }

        if ($date instanceof DateTimeInterface) {
            return $date->format('Y-m-d');
        }

        return Carbon::parse($date)->format('Y-m-d');
    }

    public static function currency(float|int|string|null $amount): string
    {
        $num = (float) ($amount ?? 0);

        return 'Rp '.number_format($num, 0, ',', '.');
    }

    public static function currencyCompact(float|int|string|null $amount): string
    {
        $num = (float) ($amount ?? 0);

        if ($num >= 1_000_000_000) {
            return 'Rp '.number_format($num / 1_000_000_000, 1, ',', '.').'M';
        }

        if ($num >= 1_000_000) {
            return 'Rp '.number_format($num / 1_000_000, 1, ',', '.').' jt';
        }

        return self::currency($num);
    }

    public static function toUsd(float|int|string|null $idrAmount, ?int $rate = null): float
    {
        $usdRate = $rate && $rate > 0 ? $rate : (int) config('app.usd_rate', 17500);
        $num = (float) ($idrAmount ?? 0);

        return round(($num / $usdRate) * 100) / 100;
    }
}
