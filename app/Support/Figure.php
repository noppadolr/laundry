<?php

namespace App\Support;

class Figure
{
    public static function number(?float $value, int $decimals = 1): string
    {
        return $value === null ? '-' : number_format($value, $decimals);
    }

    public static function percent(?float $value): string
    {
        return $value === null ? '-' : number_format($value * 100, 1).'%';
    }
}
