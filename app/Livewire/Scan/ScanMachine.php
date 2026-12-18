<?php

namespace App\Livewire\Scan;

use App\Enums\Ability;
use App\Enums\MachineType;
use App\Models\Machine;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('เครื่องซัก/อบ')]
class ScanMachine extends Component
{
    #[Locked]
    public int $machineId;

    #[Locked]
    public bool $isWasher;

    public function boot(): void
    {
        $this->authorize(Ability::ViewBoard->value);
    }

    public function mount(Machine $machine): void
    {
        $this->machineId = $machine->id;
        $this->isWasher = $machine->type === MachineType::Washer;
    }

    public function render(): View
    {
        return view('livewire.scan.scan-machine');
    }
}
