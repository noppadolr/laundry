<?php

namespace App\Enums;

enum ReviewReason: string
{
    case NotOnShift = 'not-on-shift';
    case WrongZone = 'wrong-zone';
    case OverCapacity = 'over-capacity';
    case HoldLongerThanWash = 'hold-longer-than-wash';
    case FailedAfterDrying = 'failed-after-drying';
    case FailedAfterCorrection = 'failed-after-correction';
    case ProgramNotForInfectious = 'program-not-for-infectious';

    public function label(): string
    {
        return match ($this) {
            self::NotOnShift => 'ยังไม่ลงเวรวันนี้',
            self::WrongZone => 'ทำงานไม่ตรงเขตที่ลงเวร',
            self::OverCapacity => 'น้ำหนักเกินพิกัดเครื่อง',
            self::HoldLongerThanWash => 'เวลาคงอุณหภูมินานกว่าเวลาซักจริง',
            self::FailedAfterDrying => 'แก้ค่าแล้วไม่ผ่าน แต่ผ้าถูกอบไปแล้ว',
            self::FailedAfterCorrection => 'แก้ค่าแล้วกลายเป็นไม่ผ่าน ขณะเครื่องมีงานอื่น',
            self::ProgramNotForInfectious => 'ผ้าติดเชื้อซักด้วยโปรแกรมที่ไม่รองรับ',
        };
    }

    /**
     * Urgent reasons are shown to both the supervisor and infection control.
     */
    public function isUrgent(): bool
    {
        return match ($this) {
            self::FailedAfterDrying, self::FailedAfterCorrection, self::ProgramNotForInfectious => true,
            default => false,
        };
    }
}
