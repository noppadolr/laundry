<?php

namespace App\Support;

use Carbon\CarbonInterface;

class Duration
{
    public static function since(CarbonInterface $start): string
    {
        return self::format($start->diffInMinutes(now()));
    }

    public static function format(float $minutes): string
    {
        $minutes = (int) floor(max(0, $minutes));

        return $minutes < 60
            ? "{$minutes} นาที"
            : intdiv($minutes, 60).' ชม. '.($minutes % 60).' นาที';
    }
}
