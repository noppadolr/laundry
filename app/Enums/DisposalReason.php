<?php

namespace App\Enums;

enum DisposalReason: string
{
    case Torn = 'torn';
    case Stained = 'stained';
    case WornOut = 'worn-out';
    case Lost = 'lost';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Torn => 'ขาด/ชำรุด',
            self::Stained => 'เปื้อนถาวร',
            self::WornOut => 'หมดอายุการใช้งาน',
            self::Lost => 'สูญหาย',
            self::Other => 'อื่น ๆ',
        };
    }
}
