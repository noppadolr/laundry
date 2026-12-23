<?php

namespace App\Services;

use App\Data\StartDryData;
use App\Enums\MachineType;
use App\Enums\ReviewReason;
use App\Enums\WashLoadStatus;
use App\Enums\Zone;
use App\Exceptions\BusinessRuleException;
use App\Models\DryLoad;
use App\Models\Machine;
use App\Models\User;
use App\Models\WashLoad;
use Illuminate\Support\Facades\DB;

class DryLoadService
{
    public function __construct(
        private AttendanceService $attendance,
        private ReviewService $reviews,
        private AuditLogger $audit,
        private StockService $stock,
    ) {}

    /**
     * Start drying one or more passed loads. A load stays available until it is moved out completely.
     */
    public function start(StartDryData $data, User $actor): DryLoad
    {
        if ($data->washLoads === []) {
            throw new BusinessRuleException('กรุณาเลือกรอบซักอย่างน้อย 1 รอบ');
        }

        $washerIds = WashLoad::query()->whereKey(array_keys($data->washLoads))->pluck('machine_id')->all();

        return DB::transaction(function () use ($data, $actor, $washerIds) {
            $machine = $this->lockMachines($data->machineId, $washerIds);

            if ($machine->type !== MachineType::Dryer) {
                throw new BusinessRuleException("{$machine->name} ไม่ใช่เครื่องอบผ้า");
            }

            if (! $machine->isActive()) {
                throw new BusinessRuleException("{$machine->name} ใช้งานไม่ได้: ".($machine->status_reason ?? $machine->status->label()));
            }

            // A plain read: the machine row lock makes it safe, and a locking read would deadlock on index gaps in MySQL.
            $isBusy = DryLoad::query()
                ->where('machine_id', $machine->id)
                ->whereNull('ended_at')
                ->whereNull('cancelled_at')
                ->exists();

            if ($isBusy) {
                throw new BusinessRuleException("{$machine->name} กำลังอบอยู่ ต้องจบรอบเดิมก่อน");
            }

            $washLoads = WashLoad::query()->whereKey(array_keys($data->washLoads))->orderBy('id')->lockForUpdate()->get();

            $allCanBeDried = $washLoads->count() === count($data->washLoads)
                && $washLoads->every(fn (WashLoad $load) => $load->status === WashLoadStatus::Passed);

            if (! $allCanBeDried) {
                throw new BusinessRuleException('อบได้เฉพาะรอบซักที่ผ่านและยังมีผ้ารออบ');
            }

            $dryLoad = DryLoad::query()->create([
                'machine_id' => $machine->id,
                'started_at' => now(),
                'started_by' => $actor->id,
            ]);

            foreach ($washLoads as $washLoad) {
                $isFullyMoved = $data->washLoads[$washLoad->id];
                $dryLoad->washLoads()->attach($washLoad->id, ['is_fully_moved' => $isFullyMoved]);

                if ($isFullyMoved) {
                    $washLoad->update(['status' => WashLoadStatus::Dried]);
                }
            }

            $this->attendance->flagZoneIssue($dryLoad, $actor, 'เริ่มอบ', Zone::Clean);

            return $dryLoad;
        });
    }

    public function finish(DryLoad $dryLoad, float $dryKg, User $actor): DryLoad
    {
        if ($dryKg <= 0) {
            throw new BusinessRuleException('น้ำหนักผ้าแห้งต้องมากกว่า 0');
        }

        return DB::transaction(function () use ($dryLoad, $dryKg, $actor) {
            $machine = Machine::query()->lockForUpdate()->findOrFail($dryLoad->machine_id);
            $dryLoad = $this->lockRunning($dryLoad);
            $dryLoad->update(['dry_kg' => $dryKg, 'ended_at' => now(), 'ended_by' => $actor->id]);

            $this->flagOverCapacity($dryLoad, $machine);
            $this->attendance->flagZoneIssue($dryLoad, $actor, 'จบอบ', Zone::Clean);
            $this->stock->receiveDried($dryLoad, $actor);

            return $dryLoad;
        });
    }

    /**
     * Cancel a running dry load and make its wash loads available again.
     */
    public function cancel(DryLoad $dryLoad, string $reason, User $actor): DryLoad
    {
        if (blank($reason)) {
            throw new BusinessRuleException('กรุณาใส่เหตุผล');
        }

        $washerIds = $dryLoad->washLoads()->pluck('wash_loads.machine_id')->all();

        return DB::transaction(function () use ($dryLoad, $reason, $actor, $washerIds) {
            $this->lockMachines($dryLoad->machine_id, $washerIds);
            $dryLoad = $this->lockRunning($dryLoad);
            $dryLoad->fill(['cancelled_at' => now(), 'ended_by' => $actor->id]);
            $this->audit->save($actor, $dryLoad, 'dry.cancelled', $reason);

            $washLoads = $dryLoad->washLoads()
                ->wherePivot('is_fully_moved', true)
                ->where('status', WashLoadStatus::Dried)
                ->orderBy('wash_loads.id')
                ->lockForUpdate()
                ->get();

            foreach ($washLoads as $washLoad) {
                $washLoad->status = WashLoadStatus::Passed;
                $this->audit->save($actor, $washLoad, 'wash.dry-cancelled', $reason);
            }

            return $dryLoad;
        });
    }

    public function flagOverCapacity(DryLoad $dryLoad, Machine $machine): void
    {
        if ($dryLoad->dry_kg > $machine->capacity_kg) {
            $this->reviews->flag(
                $dryLoad,
                ReviewReason::OverCapacity,
                "{$dryLoad->dry_kg} กก. จากพิกัด {$machine->capacity_kg} กก.",
            );
        }
    }

    /**
     * Lock the dryer together with the washers of its loads, always in the same order. Changing the status of a wash
     * load makes MySQL lock its washer too, so taking that lock later could deadlock with work on the washer.
     *
     * @param  array<int, int>  $washerIds  Read before the transaction, so that its first read sees current data.
     */
    private function lockMachines(int $dryerId, array $washerIds): Machine
    {
        return Machine::query()->whereKey([$dryerId, ...$washerIds])->orderBy('id')->lockForUpdate()->get()->findOrFail($dryerId);
    }

    private function lockRunning(DryLoad $dryLoad): DryLoad
    {
        $dryLoad = DryLoad::query()->lockForUpdate()->findOrFail($dryLoad->id);

        if (! $dryLoad->isRunning()) {
            throw new BusinessRuleException('รอบอบนี้จบไปแล้ว');
        }

        return $dryLoad;
    }
}
