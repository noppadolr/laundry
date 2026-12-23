<?php

namespace App\Enums;

enum UserRole: string
{
    case Staff = 'staff';
    case Supervisor = 'supervisor';
    case InfectionControl = 'ic';
    case Executive = 'executive';
    case Admin = 'admin';
    case Ward = 'ward';

    public function label(): string
    {
        return match ($this) {
            self::Staff => 'พนักงานซักฟอก',
            self::Supervisor => 'หัวหน้างานซักฟอก',
            self::InfectionControl => 'พยาบาลควบคุมการติดเชื้อ',
            self::Executive => 'ผู้บริหาร',
            self::Admin => 'ผู้ดูแลระบบ',
            self::Ward => 'หอผู้ป่วย',
        };
    }

    /**
     * Get the name of the route each role lands on after logging in.
     */
    public function homeRoute(): string
    {
        return match ($this) {
            self::Staff, self::Supervisor => 'machines.board',
            self::InfectionControl => 'infection-control',
            self::Executive => 'dashboard',
            self::Admin => 'admin.users',
            self::Ward => 'linen-requests',
        };
    }
}
