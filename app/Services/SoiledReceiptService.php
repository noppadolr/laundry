<?php

namespace App\Services;

use App\Data\ReceiptData;
use App\Enums\Zone;
use App\Exceptions\BusinessRuleException;
use App\Models\Cart;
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
            $cart = Cart::query()->findOrFail($data->cartId);

            if (! $orgUnit->is_active) {
                throw new BusinessRuleException('หอนี้ถูกปิดใช้งาน รับผ้าไม่ได้');
            }

            if (! $cart->is_active) {
                throw new BusinessRuleException('รถคันนี้ถูกปิดใช้งาน กรุณาเลือกรถคันอื่น');
            }

            $receipt = SoiledReceipt::query()->create([
                'org_unit_id' => $orgUnit->id,
                'cart_id' => $cart->id,
                'linen_type' => $data->linenType,
                'gross_kg' => $data->grossKg,
                'tare_kg' => $cart->tare_kg,
                'net_kg' => self::netKg($data->grossKg, $cart->tare_kg),
                'received_at' => now(),
                'recorded_by' => $actor->id,
            ]);

            $this->attendance->flagZoneIssue($receipt, $actor, 'รับผ้าเปื้อน', Zone::Dirty);

            return $receipt;
        });
    }

    public static function netKg(float $grossKg, float $tareKg): float
    {
        $netKg = round($grossKg - $tareKg, 2);

        if ($netKg <= 0) {
            throw new BusinessRuleException('น้ำหนักรวมต้องมากกว่าน้ำหนักรถ ('.(float) $tareKg.' กก.)');
        }

        return $netKg;
    }
}
