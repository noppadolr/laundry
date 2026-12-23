<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Dried = 'dried';
    case DriedCorrection = 'dried-correction';
    case Purchase = 'purchase';
    case Issue = 'issue';
    case Disposal = 'disposal';
    case Count = 'count';

    public function label(): string
    {
        return match ($this) {
            self::Dried => 'รับจากการอบ',
            self::DriedCorrection => 'แก้น้ำหนักรอบอบ',
            self::Purchase => 'รับผ้าใหม่',
            self::Issue => 'จ่ายให้หอผู้ป่วย',
            self::Disposal => 'จำหน่ายออก',
            self::Count => 'ตรวจนับ',
        };
    }
}
