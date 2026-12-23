<?php

namespace App\Enums;

enum SettingKey: string
{
    case Beds = 'beds';
    case DefaultLoadPct = 'default_load_pct';
    case TargetKgPerPersonDay = 'target_kg_per_person_day';
    case ProductiveHoursPerDay = 'productive_hours_per_day';
    case DryMinutesAlert = 'dry_minutes_alert';
    case LinenCostPerKg = 'linen_cost_per_kg';

    public function label(): string
    {
        return match ($this) {
            self::Beds => 'จำนวนเตียง',
            self::DefaultLoadPct => 'ร้อยละการบรรจุเริ่มต้นของเครื่องใหม่',
            self::TargetKgPerPersonDay => 'เป้าหมายผลผลิต (กก./คน/วัน)',
            self::ProductiveHoursPerDay => 'ชั่วโมงทำงานจริง (ชม./คน/วัน)',
            self::DryMinutesAlert => 'เตือนเมื่อเวลาอบเฉลี่ยเกิน (นาที)',
            self::LinenCostPerKg => 'ต้นทุนผ้า (บาท/กก.) 0 = ยังไม่กำหนด',
        };
    }

    public function default(): float
    {
        return match ($this) {
            self::Beds => 277,
            self::DefaultLoadPct => 80,
            self::TargetKgPerPersonDay => 150,
            self::ProductiveHoursPerDay => 7,
            self::DryMinutesAlert => 64,
            self::LinenCostPerKg => 0,
        };
    }
}
