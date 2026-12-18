<?php

namespace App\Services;

use App\Data\ReceiptData;
use App\Enums\Zone;
use App\Exceptions\BusinessRuleException;
use App\Models\OrgUnit;
use App\Models\SoiledReceipt;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SoiledReceiptService
{
    public function __construct(private AttendanceService $attendance) {}

    public function record(ReceiptData $data, User $actor): SoiledReceipt
    {
        return DB::transaction(function () use ($data, $actor) {
            $orgUnit = OrgUnit::query()->findOrFail($data->orgUnitId);

            if (! $orgUnit->is_active) {
                throw new BusinessRuleException('หอผู้ป่วยนี้ถูกปิดใช้งาน รับผ้าไม่ได้');
            }

            $receipt = SoiledReceipt::query()->create([
                'org_unit_id' => $orgUnit->id,
                'linen_type' => $data->linenType,
                'net_kg' => self::netKg($data->netKg),
                'received_at' => now(),
                'recorded_by' => $actor->id,
            ]);

            $this->attendance->flagZoneIssue($receipt, $actor, 'รับผ้าเปื้อน', Zone::Dirty);

            return $receipt;
        });
    }

    public static function netKg(float $netKg): float
    {
        $netKg = round($netKg, 2);

        if ($netKg <= 0) {
            throw new BusinessRuleException('น้ำหนักผ้าต้องมากกว่า 0');
        }

        return $netKg;
    }
}
