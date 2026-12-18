<?php

namespace App\Services;

use App\Data\WashProgramData;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Models\WashProgram;
use Illuminate\Support\Facades\DB;

class WashProgramService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Create or edit a program. Changing a criterion removes the approval.
     */
    public function save(WashProgramData $data, User $actor, ?WashProgram $program = null): WashProgram
    {
        return DB::transaction(function () use ($data, $actor, $program) {
            $isNew = $program === null;
            $program = $isNew ? new WashProgram : WashProgram::query()->lockForUpdate()->findOrFail($program->id);

            $program->fill([
                'name' => $data->name,
                'min_temp_c' => $data->minTempC,
                'min_hold_minutes' => $data->minHoldMinutes,
                'allow_infectious' => $data->allowInfectious,
            ]);

            if ($program->isDirty(['min_temp_c', 'min_hold_minutes', 'allow_infectious'])) {
                $program->forceFill(['approved_by' => null, 'approved_at' => null]);
            }

            $this->audit->save($actor, $program, $isNew ? 'program.created' : 'program.updated');

            return $program;
        });
    }

    /**
     * Approve the criteria the approver saw. An edit made in the meantime must be read first.
     */
    public function approve(WashProgram $seen, User $actor): void
    {
        DB::transaction(function () use ($seen, $actor) {
            $program = WashProgram::query()->lockForUpdate()->findOrFail($seen->id);

            if ($program->isApproved()) {
                throw new BusinessRuleException('โปรแกรมนี้อนุมัติแล้ว');
            }

            if (
                $program->min_temp_c !== $seen->min_temp_c
                || $program->min_hold_minutes !== $seen->min_hold_minutes
                || $program->allow_infectious !== $seen->allow_infectious
            ) {
                throw new BusinessRuleException('เกณฑ์ของโปรแกรมเพิ่งถูกแก้ไข กรุณาตรวจสอบอีกครั้งก่อนอนุมัติ');
            }

            $program->forceFill(['approved_by' => $actor->id, 'approved_at' => now()]);
            $this->audit->save($actor, $program, 'program.approved');
        });
    }

    public function revoke(WashProgram $program, string $reason, User $actor): void
    {
        if (blank($reason)) {
            throw new BusinessRuleException('กรุณาใส่เหตุผลที่ยกเลิกอนุมัติ');
        }

        DB::transaction(function () use ($program, $reason, $actor) {
            $program = WashProgram::query()->lockForUpdate()->findOrFail($program->id);
            $program->forceFill(['approved_by' => null, 'approved_at' => null]);
            $this->audit->save($actor, $program, 'program.revoked', $reason);
        });
    }
}
