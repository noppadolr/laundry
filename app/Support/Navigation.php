<?php

namespace App\Support;

use App\Enums\Ability;
use App\Models\User;

class Navigation
{
    /**
     * Get the menu groups that contain at least one page the user may open.
     *
     * @return array<string, array<int, array{label: string, icon: string, route: string}>>
     */
    public static function for(User $user): array
    {
        $groups = [
            'งานประจำวัน' => [
                ['กระดานเครื่อง', 'squares-2x2', 'machines.board', Ability::ViewBoard],
                ['รับผ้าเปื้อน', 'inbox-arrow-down', 'receipts.create', Ability::RecordWork],
                ['ลงเวร', 'users', 'attendance', Ability::ManageAttendance],
            ],
            'คลังผ้าสะอาด' => [
                ['ขอเบิกผ้า', 'shopping-bag', 'linen-requests', Ability::RequestLinen],
                ['จ่ายผ้า', 'truck', 'stock.issue', Ability::RecordStock],
                ['คลังผ้า', 'archive-box', 'stock', Ability::ViewStock],
            ],
            'ติดตามคุณภาพ' => [
                ['รายการที่ต้องตรวจ', 'exclamation-triangle', 'reviews', Ability::ReviewRecords],
                ['งานควบคุมการติดเชื้อ', 'shield-check', 'infection-control', Ability::ApprovePrograms],
                ['ประวัติ', 'clock', 'history', Ability::ViewHistory],
                ['Dashboard', 'chart-bar', 'dashboard', Ability::ViewDashboard],
            ],
            'ผู้ดูแลระบบ' => [
                ['ผู้ใช้', 'user-group', 'admin.users', Ability::ManageSystem],
                ['เครื่อง', 'cog-6-tooth', 'admin.machines', Ability::ManageSystem],
                ['หอผู้ป่วย', 'building-office-2', 'admin.org-units', Ability::ManageSystem],
                ['เวร', 'calendar-days', 'admin.shifts', Ability::ManageSystem],
                ['โปรแกรมซัก', 'beaker', 'admin.programs', Ability::ManagePrograms],
                ['ค่าตั้ง', 'adjustments-horizontal', 'admin.settings', Ability::ManageSystem],
                ['พิมพ์ QR', 'qr-code', 'admin.labels', Ability::ManageSystem],
            ],
        ];

        $visible = [];

        foreach ($groups as $heading => $items) {
            foreach ($items as [$label, $icon, $route, $ability]) {
                if ($user->can($ability->value)) {
                    $visible[$heading][] = ['label' => $label, 'icon' => $icon, 'route' => $route];
                }
            }
        }

        return $visible;
    }
}
