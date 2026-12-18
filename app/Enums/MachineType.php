<?php

namespace App\Enums;

enum MachineType: string
{
    case Washer = 'washer';
    case Dryer = 'dryer';

    public function label(): string
    {
        return match ($this) {
            self::Washer => 'เครื่องซักผ้า',
            self::Dryer => 'เครื่องอบผ้า',
        };
    }
}
