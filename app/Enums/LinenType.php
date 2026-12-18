<?php

namespace App\Enums;

enum LinenType: string
{
    case General = 'general';
    case Infectious = 'infectious';

    public function label(): string
    {
        return match ($this) {
            self::General => 'ผ้าทั่วไป',
            self::Infectious => 'ผ้าติดเชื้อ',
        };
    }
}
