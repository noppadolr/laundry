<?php

namespace App\Enums;

enum Zone: string
{
    case Dirty = 'dirty';
    case Clean = 'clean';

    public function label(): string
    {
        return match ($this) {
            self::Dirty => 'เขตผ้าเปื้อน',
            self::Clean => 'เขตผ้าสะอาด',
        };
    }
}
