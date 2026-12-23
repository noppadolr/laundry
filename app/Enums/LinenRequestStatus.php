<?php

namespace App\Enums;

enum LinenRequestStatus: string
{
    case Pending = 'pending';
    case Issued = 'issued';
    case Received = 'received';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'รอจ่าย',
            self::Issued => 'จ่ายแล้ว รอยืนยันรับ',
            self::Received => 'รับแล้ว',
            self::Cancelled => 'ยกเลิก',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Issued => 'blue',
            self::Received => 'green',
            self::Cancelled => 'zinc',
        };
    }
}
