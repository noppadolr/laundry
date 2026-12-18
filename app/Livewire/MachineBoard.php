<?php

namespace App\Livewire;

use App\Enums\Ability;
use App\Enums\MachineStatus;
use App\Enums\MachineType;
use App\Enums\WashLoadStatus;
use App\Livewire\Concerns\ShowsResult;
use App\Models\Machine;
use App\Models\WashLoad;
use App\Services\MachineService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('กระดานเครื่อง')]
class MachineBoard extends Component
{
    use ShowsResult;

    #[Locked]
    public ?int $machineId = null;

    public string $status = '';

    public string $reason = '';

    public bool $showStatusForm = false;

    public function boot(): void
    {
        $this->authorize(Ability::ViewBoard->value);
    }

    public function mount(): void
    {
        $this->showResultOfPreviousPage();
    }

    public function editStatus(int $machineId): void
    {
        $this->authorize(Ability::ChangeMachineStatus->value);
        $machine = Machine::query()->findOrFail($machineId);
        $this->resetValidation();
        $this->machineId = $machine->id;
        $this->status = $machine->status->value;
        $this->reason = (string) $machine->status_reason;
        $this->showStatusForm = true;
    }

    public function saveStatus(MachineService $machines): void
    {
        $this->authorize(Ability::ChangeMachineStatus->value);
        $this->validate([
            'status' => ['required', Rule::enum(MachineStatus::class)],
            'reason' => [Rule::requiredIf($this->status !== MachineStatus::Active->value), 'string', 'max:255'],
        ]);

        $this->showStatusForm = false;

        $this->attempt(function () use ($machines) {
            $machine = Machine::query()->findOrFail($this->machineId);
            $machines->changeStatus($machine, MachineStatus::from($this->status), $this->reason, Auth::user());
            $this->showSuccess('เปลี่ยนสถานะเครื่องแล้ว', $machine->name);
        });
    }

    public function render(): View
    {
        return view('livewire.machine-board', [
            'groups' => Machine::query()
                ->with(['runningWashLoad', 'heldWashLoad', 'runningDryLoad'])
                ->orderBy('code')
                ->get()
                ->groupBy(fn (Machine $machine) => $machine->type->value)
                ->sortKeysDesc(),
            'types' => MachineType::class,
            'waiting' => WashLoad::query()->where('status', WashLoadStatus::Passed)->with('machine')->orderBy('ended_at')->get(),
            'canRecord' => Auth::user()->can(Ability::RecordWork->value),
            'canChangeStatus' => Auth::user()->can(Ability::ChangeMachineStatus->value),
        ]);
    }
}
