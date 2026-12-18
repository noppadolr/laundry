<?php

namespace App\Enums;

enum MachineStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Down = 'down';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'พร้อมใช้',
            self::Inactive => 'ยังไม่เปิดใช้',
            self::Down => 'เสีย/หยุดใช้',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Active => 'green',
            self::Inactive => 'zinc',
            self::Down => 'red',
        };
    }
}
