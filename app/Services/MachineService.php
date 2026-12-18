<?php

namespace App\Services;

use App\Enums\MachineStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Machine;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class MachineService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Change the status of a machine. A load that is already inside can still be finished.
     */
    public function changeStatus(Machine $machine, MachineStatus $status, ?string $reason, User $actor): void
    {
        if ($status !== MachineStatus::Active && blank($reason)) {
            throw new BusinessRuleException('กรุณาใส่เหตุผลที่หยุดใช้เครื่อง');
        }

        DB::transaction(function () use ($machine, $status, $reason, $actor) {
            $machine = Machine::query()->lockForUpdate()->findOrFail($machine->id);
            $machine->fill([
                'status' => $status,
                'status_reason' => $status === MachineStatus::Active ? null : $reason,
            ]);
            $this->audit->save($actor, $machine, 'machine.status-changed', $reason);
        });
    }
}
