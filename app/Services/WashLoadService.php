<?php

namespace App\Services;

use App\Data\StartWashData;
use App\Enums\MachineType;
use App\Enums\ReviewReason;
use App\Enums\WashLoadStatus;
use App\Enums\Zone;
use App\Exceptions\BusinessRuleException;
use App\Models\Machine;
use App\Models\User;
use App\Models\WashLoad;
use App\Models\WashProgram;
use Illuminate\Support\Facades\DB;

/**
 * Every operation locks the machine row first, so two devices cannot act on one machine at once.
 */
class WashLoadService
{
    public function __construct(
        private AttendanceService $attendance,
        private ReviewService $reviews,
        private AuditLogger $audit,
    ) {}

    /**
     * Start a load. When the machine holds a failed load, the new load is its rewash.
     */
    public function start(StartWashData $data, User $actor): WashLoad
    {
        return DB::transaction(function () use ($data, $actor) {
            $machine = $this->lockUsableWasher($data->machineId);
            $held = $this->openLoad($machine, WashLoadStatus::Hold);

            return $this->createLoad($machine, $data, $held, $actor);
        });
    }

    /**
     * Rewash a failed load in another washer because its own washer cannot be used.
     */
    public function rewashElsewhere(WashLoad $held, StartWashData $data, string $reason, User $actor): WashLoad
    {
        $this->ensureReason($reason);

        return DB::transaction(function () use ($held, $data, $reason, $actor) {
            Machine::query()->whereKey([$held->machine_id, $data->machineId])->orderBy('id')->lockForUpdate()->get();
            $held = WashLoad::query()->lockForUpdate()->findOrFail($held->id);

            if ($held->status !== WashLoadStatus::Hold) {
                throw new BusinessRuleException('รอบนี้ไม่ได้รอซักซ้ำแล้ว');
            }

            if (Machine::query()->findOrFail($held->machine_id)->isActive()) {
                throw new BusinessRuleException('เครื่องเดิมยังใช้งานได้ ต้องซักซ้ำที่เครื่องเดิม');
            }

            $machine = $this->lockUsableWasher($data->machineId);

            if ($this->openLoad($machine, WashLoadStatus::Hold) !== null) {
                throw new BusinessRuleException('เครื่องปลายทางมีผ้าของตัวเองที่รอซักซ้ำอยู่');
            }

            $load = $this->createLoad($machine, $data, $held, $actor);
            $this->audit->record(
                $actor,
                $load,
                'wash.rewash-moved',
                ['machine_id' => $held->machine_id],
                ['machine_id' => $machine->id],
                $reason,
            );

            return $load;
        });
    }

    /**
     * Finish a running load. The result follows only from the measured values.
     */
    public function finish(WashLoad $load, float $holdTempC, int $holdMinutes, User $actor): WashLoad
    {
        return DB::transaction(function () use ($load, $holdTempC, $holdMinutes, $actor) {
            $load = $this->lockRunning($load);

            $load->fill([
                'hold_temp_c' => $holdTempC,
                'hold_minutes' => $holdMinutes,
                'ended_at' => now(),
                'ended_by' => $actor->id,
            ]);
            $load->status = $load->meetsCriteria() ? WashLoadStatus::Passed : WashLoadStatus::Hold;
            $load->save();

            $this->flagHoldLongerThanWash($load);
            $this->attendance->flagZoneIssue($load, $actor, 'จบซัก', Zone::Dirty, Zone::Clean);

            return $load;
        });
    }

    /**
     * Cancel a running load that was started by mistake or stopped by a breakdown.
     */
    public function cancel(WashLoad $load, string $reason, User $actor): WashLoad
    {
        $this->ensureReason($reason);

        $originalMachineId = WashLoad::query()->whereKey($load->rewash_of_id)->value('machine_id');

        return DB::transaction(function () use ($load, $reason, $actor, $originalMachineId) {
            Machine::query()->whereKey([$load->machine_id, $originalMachineId])->orderBy('id')->lockForUpdate()->get();
            $load = $this->lockRunning($load);
            $load->fill(['status' => WashLoadStatus::Cancelled, 'ended_at' => now(), 'ended_by' => $actor->id]);
            $this->audit->save($actor, $load, 'wash.cancelled', $reason);

            if ($load->rewash_of_id !== null) {
                $original = WashLoad::query()->lockForUpdate()->findOrFail($load->rewash_of_id);
                $original->status = WashLoadStatus::Hold;
                $this->audit->save($actor, $original, 'wash.rewash-cancelled', $reason);
            }

            return $load;
        });
    }

    public function flagOverCapacity(WashLoad $load, Machine $machine): void
    {
        if ($load->load_kg > $machine->capacity_kg) {
            $this->reviews->flag(
                $load,
                ReviewReason::OverCapacity,
                "{$load->load_kg} กก. จากพิกัด {$machine->capacity_kg} กก.",
            );
        }
    }

    public function flagHoldLongerThanWash(WashLoad $load): void
    {
        $actualMinutes = (int) ceil($load->started_at->diffInMinutes($load->ended_at));

        if ($load->hold_minutes > $actualMinutes) {
            $this->reviews->flag(
                $load,
                ReviewReason::HoldLongerThanWash,
                "บันทึก {$load->hold_minutes} นาที แต่ซักจริง {$actualMinutes} นาที",
            );
        }
    }

    private function createLoad(Machine $machine, StartWashData $data, ?WashLoad $original, User $actor): WashLoad
    {
        $linenType = $original === null ? $data->linenType : $original->linen_type;
        $loadKg = $original === null ? ($data->loadKg ?? $machine->defaultLoadKg()) : $original->load_kg;

        if ($linenType === null) {
            throw new BusinessRuleException('กรุณาเลือกประเภทผ้า');
        }

        if ($loadKg <= 0) {
            throw new BusinessRuleException('น้ำหนักผ้าต้องมากกว่า 0');
        }

        $program = WashProgram::query()->lockForUpdate()->findOrFail($data->programId);

        if (! $program->isApproved()) {
            throw new BusinessRuleException("โปรแกรม \"{$program->name}\" ยังไม่ได้รับอนุมัติจากพยาบาล IC");
        }

        if (! $program->accepts($linenType)) {
            throw new BusinessRuleException("โปรแกรม \"{$program->name}\" ใช้กับผ้าติดเชื้อไม่ได้");
        }

        $load = WashLoad::query()->create([
            'machine_id' => $machine->id,
            'wash_program_id' => $program->id,
            'rewash_of_id' => $original?->id,
            'linen_type' => $linenType,
            'load_kg' => $loadKg,
            'load_is_default' => $original === null ? $loadKg === $machine->defaultLoadKg() : $original->load_is_default,
            'required_temp_c' => $program->min_temp_c,
            'required_minutes' => $program->min_hold_minutes,
            'status' => WashLoadStatus::Running,
            'started_at' => now(),
            'started_by' => $actor->id,
        ]);

        $original?->update(['status' => WashLoadStatus::Rewashed]);

        $this->flagOverCapacity($load, $machine);
        $this->attendance->flagZoneIssue($load, $actor, 'เริ่มซัก', Zone::Dirty);

        return $load;
    }

    private function lockUsableWasher(int $machineId): Machine
    {
        $machine = Machine::query()->lockForUpdate()->findOrFail($machineId);

        if ($machine->type !== MachineType::Washer) {
            throw new BusinessRuleException("{$machine->name} ไม่ใช่เครื่องซักผ้า");
        }

        if (! $machine->isActive()) {
            throw new BusinessRuleException("{$machine->name} ใช้งานไม่ได้: ".($machine->status_reason ?? $machine->status->label()));
        }

        if ($this->openLoad($machine, WashLoadStatus::Running) !== null) {
            throw new BusinessRuleException("{$machine->name} กำลังซักอยู่ ต้องจบรอบเดิมก่อน");
        }

        return $machine;
    }

    private function lockRunning(WashLoad $load): WashLoad
    {
        Machine::query()->lockForUpdate()->findOrFail($load->machine_id);
        $load = WashLoad::query()->lockForUpdate()->findOrFail($load->id);

        if ($load->status !== WashLoadStatus::Running) {
            throw new BusinessRuleException('รอบนี้จบไปแล้ว');
        }

        return $load;
    }

    /**
     * The caller holds the machine row lock, which already makes this read safe. Locking here as well would lock
     * index gaps in MySQL and deadlock with loads that start in other machines.
     */
    private function openLoad(Machine $machine, WashLoadStatus $status): ?WashLoad
    {
        return WashLoad::query()
            ->where('machine_id', $machine->id)
            ->where('status', $status)
            ->orderBy('id')
            ->first();
    }

    private function ensureReason(string $reason): void
    {
        if (blank($reason)) {
            throw new BusinessRuleException('กรุณาใส่เหตุผล');
        }
    }
}
