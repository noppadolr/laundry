<?php

namespace App\Services;

use App\Enums\LinenRequestStatus;
use App\Enums\Zone;
use App\Exceptions\BusinessRuleException;
use App\Models\LinenRequest;
use App\Models\OrgUnit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LinenRequestService
{
    public function __construct(
        private StockService $stock,
        private AttendanceService $attendance,
        private AuditLogger $audit,
    ) {}

    /**
     * Request linen for the ward of the user. A ward has one waiting request at a time, so a double tap adds nothing.
     */
    public function request(float $kg, ?string $note, User $actor): LinenRequest
    {
        $kg = StockService::positiveKg($kg);

        return DB::transaction(function () use ($kg, $note, $actor) {
            $orgUnit = OrgUnit::query()->lockForUpdate()->find($actor->org_unit_id);

            if ($orgUnit === null) {
                throw new BusinessRuleException('บัญชีนี้ยังไม่ได้ผูกกับหอผู้ป่วย กรุณาติดต่อผู้ดูแลระบบ');
            }

            if (! $orgUnit->is_active) {
                throw new BusinessRuleException('หอผู้ป่วยนี้ถูกปิดใช้งาน ขอเบิกผ้าไม่ได้');
            }

            $isWaiting = LinenRequest::query()
                ->where('org_unit_id', $orgUnit->id)
                ->where('status', LinenRequestStatus::Pending)
                ->exists();

            if ($isWaiting) {
                throw new BusinessRuleException('มีใบขอที่รอจ่ายอยู่แล้ว ถ้าต้องการเปลี่ยนจำนวน ให้ยกเลิกใบเดิมก่อน');
            }

            return LinenRequest::query()->create([
                'org_unit_id' => $orgUnit->id,
                'status' => LinenRequestStatus::Pending,
                'requested_kg' => $kg,
                'note' => $note,
                'requested_at' => now(),
                'requested_by' => $actor->id,
            ]);
        });
    }

    /**
     * Issue the linen that was really weighed, which may differ from the requested weight.
     */
    public function issue(LinenRequest $request, float $kg, User $actor): LinenRequest
    {
        $kg = StockService::positiveKg($kg);

        return DB::transaction(function () use ($request, $kg, $actor) {
            $request = $this->lock($request, LinenRequestStatus::Pending, 'ใบขอนี้ถูกจ่ายหรือยกเลิกไปแล้ว');
            $request->update([
                'status' => LinenRequestStatus::Issued,
                'issued_kg' => $kg,
                'issued_at' => now(),
                'issued_by' => $actor->id,
            ]);
            $this->attendance->flagZoneIssue($request, $actor, 'จ่ายผ้า', Zone::Clean);
            $this->stock->issue($request, $actor);

            return $request;
        });
    }

    public function confirmReceipt(LinenRequest $request, User $actor): LinenRequest
    {
        return DB::transaction(function () use ($request, $actor) {
            $request = $this->lock($request, LinenRequestStatus::Issued, 'ใบขอนี้ยืนยันรับไปแล้วหรือยังไม่ได้จ่าย');
            $this->ensureOwnWard($request, $actor);
            $request->update([
                'status' => LinenRequestStatus::Received,
                'received_at' => now(),
                'received_by' => $actor->id,
            ]);

            return $request;
        });
    }

    /**
     * Cancel a waiting request, by its ward or by the laundry.
     */
    public function cancel(LinenRequest $request, string $reason, User $actor): LinenRequest
    {
        if (blank($reason)) {
            throw new BusinessRuleException('กรุณาใส่เหตุผล');
        }

        return DB::transaction(function () use ($request, $reason, $actor) {
            $request = $this->lock($request, LinenRequestStatus::Pending, 'ใบขอนี้ถูกจ่ายหรือยกเลิกไปแล้ว');

            if ($actor->isWard()) {
                $this->ensureOwnWard($request, $actor);
            }

            $request->fill(['status' => LinenRequestStatus::Cancelled, 'cancelled_at' => now()]);
            $this->audit->save($actor, $request, 'linen-request.cancelled', $reason);

            return $request;
        });
    }

    private function ensureOwnWard(LinenRequest $request, User $actor): void
    {
        if ($request->org_unit_id !== $actor->org_unit_id) {
            throw new BusinessRuleException('ใบขอนี้เป็นของหอผู้ป่วยอื่น');
        }
    }

    private function lock(LinenRequest $request, LinenRequestStatus $expected, string $refusal): LinenRequest
    {
        $request = LinenRequest::query()->lockForUpdate()->findOrFail($request->id);

        if ($request->status !== $expected) {
            throw new BusinessRuleException($refusal);
        }

        return $request;
    }
}
