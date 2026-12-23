<?php

namespace App\Services;

use App\Data\AttendanceData;
use App\Enums\ReviewReason;
use App\Enums\Zone;
use App\Exceptions\BusinessRuleException;
use App\Models\DryLoad;
use App\Models\LinenRequest;
use App\Models\ShiftAttendance;
use App\Models\SoiledReceipt;
use App\Models\User;
use App\Models\WashLoad;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function __construct(private AuditLogger $audit, private ReviewService $reviews) {}

    /**
     * Explain why the user is not expected to do this work today, or return null when they are.
     */
    public function zoneIssue(User $user, Zone ...$allowedZones): ?ReviewReason
    {
        $zones = ShiftAttendance::query()
            ->where('user_id', $user->id)
            ->whereDate('work_date', today())
            ->get()
            ->pluck('zone');

        if ($zones->isEmpty()) {
            return ReviewReason::NotOnShift;
        }

        return $zones->contains(fn (Zone $zone) => in_array($zone, $allowedZones, true)) ? null : ReviewReason::WrongZone;
    }

    /**
     * Mark work done outside the user's shift or zone for review, without blocking it.
     */
    public function flagZoneIssue(SoiledReceipt|WashLoad|DryLoad|LinenRequest $record, User $user, string $work, Zone ...$allowedZones): void
    {
        $issue = $this->zoneIssue($user, ...$allowedZones);

        if ($issue !== null) {
            $this->reviews->flag($record, $issue, "{$work} โดย {$user->name}");
        }
    }

    /**
     * Add an attendance, or change an existing one. Changing an earlier day needs a reason.
     */
    public function save(AttendanceData $data, User $actor, ?ShiftAttendance $attendance = null, ?string $reason = null): ShiftAttendance
    {
        return DB::transaction(function () use ($data, $actor, $attendance, $reason) {
            $isNew = $attendance === null;
            $attendance = $isNew
                ? new ShiftAttendance
                : ShiftAttendance::query()->lockForUpdate()->findOrFail($attendance->id);

            $this->ensureReason($isNew ? $data->workDate : $attendance->work_date->toDateString(), $reason);

            if ($data->workDate > today()->addMonth()->toDateString()) {
                throw new BusinessRuleException('ลงเวรล่วงหน้าได้ไม่เกิน 1 เดือน');
            }

            if ($data->regularHours + $data->otHours <= 0 || $data->regularHours + $data->otHours > 24) {
                throw new BusinessRuleException('ชั่วโมงปกติรวม OT ต้องมากกว่า 0 และไม่เกิน 24 ชั่วโมง');
            }

            User::query()->lockForUpdate()->findOrFail($data->userId);

            $isDuplicate = ShiftAttendance::query()
                ->where('user_id', $data->userId)
                ->where('shift_id', $data->shiftId)
                ->whereDate('work_date', $data->workDate)
                ->when(! $isNew, fn ($query) => $query->whereKeyNot($attendance->id))
                ->exists();

            if ($isDuplicate) {
                throw new BusinessRuleException('คนนี้ลงเวรนี้ในวันดังกล่าวแล้ว');
            }

            $attendance->fill([
                'user_id' => $data->userId,
                'work_date' => $data->workDate,
                'shift_id' => $data->shiftId,
                'zone' => $data->zone,
                'regular_hours' => $data->regularHours,
                'ot_hours' => $data->otHours,
            ]);
            $this->audit->save($actor, $attendance, $isNew ? 'attendance.created' : 'attendance.updated', $reason);

            return $attendance;
        });
    }

    public function delete(ShiftAttendance $attendance, User $actor, ?string $reason = null): void
    {
        DB::transaction(function () use ($attendance, $actor, $reason) {
            $attendance = ShiftAttendance::query()->lockForUpdate()->findOrFail($attendance->id);
            $this->ensureReason($attendance->work_date->toDateString(), $reason);
            $this->audit->record($actor, $attendance, 'attendance.deleted', $attendance->getAttributes(), reason: $reason);
            $attendance->delete();
        });
    }

    /**
     * Copy the latest earlier day that has attendances. Existing rows and deactivated users are skipped.
     *
     * @return int The number of copied rows.
     */
    public function copyFromPreviousDay(string $workDate, User $actor, ?string $reason = null): int
    {
        try {
            return DB::transaction(function () use ($workDate, $actor, $reason) {
                $previousDate = ShiftAttendance::query()->whereDate('work_date', '<', $workDate)->max('work_date');

                if ($previousDate === null) {
                    throw new BusinessRuleException('ไม่พบการลงเวรของวันก่อนหน้า');
                }

                $existing = ShiftAttendance::query()->whereDate('work_date', $workDate)->get()
                    ->map(fn (ShiftAttendance $row) => $row->user_id.'-'.$row->shift_id);

                $rows = ShiftAttendance::query()
                    ->whereDate('work_date', substr((string) $previousDate, 0, 10))
                    ->whereRelation('user', 'is_active', true)
                    ->get()
                    ->reject(fn (ShiftAttendance $row) => $existing->contains($row->user_id.'-'.$row->shift_id));

                foreach ($rows as $row) {
                    $this->save(new AttendanceData(
                        $row->user_id,
                        $workDate,
                        $row->shift_id,
                        $row->zone,
                        $row->regular_hours,
                        $row->ot_hours,
                    ), $actor, reason: $reason);
                }

                return $rows->count();
            });
        } catch (UniqueConstraintViolationException) {
            throw new BusinessRuleException('มีผู้อื่นกำลังลงเวรวันเดียวกัน กรุณาตรวจรายชื่อแล้วลองใหม่');
        }
    }

    private function ensureReason(string $workDate, ?string $reason): void
    {
        if ($workDate < today()->toDateString() && blank($reason)) {
            throw new BusinessRuleException('การแก้ไขเวรย้อนหลังต้องใส่เหตุผล');
        }
    }
}
