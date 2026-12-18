<?php

namespace App\Enums;

enum WashLoadStatus: string
{
    case Running = 'running';
    case Passed = 'passed';
    case Hold = 'hold';
    case Dried = 'dried';
    case Rewashed = 'rewashed';
    case Cancelled = 'cancelled';

    /**
     * Statuses that keep the washer occupied.
     *
     * @return array<int, self>
     */
    public static function occupying(): array
    {
        return [self::Running, self::Hold];
    }

    public function label(): string
    {
        return match ($this) {
            self::Running => 'กำลังซัก',
            self::Passed => 'ผ่าน รออบ',
            self::Hold => 'ไม่ผ่าน ต้องซักซ้ำ',
            self::Dried => 'อบแล้ว',
            self::Rewashed => 'ซักซ้ำแล้ว',
            self::Cancelled => 'ยกเลิก',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Running => 'blue',
            self::Passed => 'green',
            self::Hold => 'red',
            self::Dried => 'teal',
            self::Rewashed => 'amber',
            self::Cancelled => 'zinc',
        };
    }
}
