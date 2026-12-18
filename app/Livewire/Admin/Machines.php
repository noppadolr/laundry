<?php

namespace App\Livewire\Admin;

use App\Enums\Ability;
use App\Enums\MachineType;
use App\Enums\SettingKey;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\ShowsResult;
use App\Models\Machine;
use App\Services\MasterDataService;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('เครื่อง')]
class Machines extends Component
{
    use HasPerPage, ShowsResult;

    #[Locked]
    public ?int $machineId = null;

    public string $code = '';

    public string $name = '';

    public string $type = '';

    public string $capacityLb = '';

    public string $capacityKg = '';

    public string $defaultLoadPct = '';

    public bool $capacityVerified = false;

    public string $assetNo = '';

    public bool $showForm = false;

    public function boot(): void
    {
        $this->authorize(Ability::ManageSystem->value);
    }

    public function add(SettingService $settings): void
    {
        $this->resetForm();
        $this->defaultLoadPct = (string) $settings->valueOn(SettingKey::DefaultLoadPct, today()->toDateString());
        $this->showForm = true;
    }

    public function edit(int $machineId): void
    {
        $this->resetForm();
        $machine = Machine::query()->findOrFail($machineId);
        $this->machineId = $machine->id;
        $this->code = $machine->code;
        $this->name = $machine->name;
        $this->type = $machine->type->value;
        $this->capacityLb = (string) $machine->capacity_lb;
        $this->capacityKg = (string) $machine->capacity_kg;
        $this->defaultLoadPct = (string) $machine->default_load_pct;
        $this->capacityVerified = $machine->capacity_verified;
        $this->assetNo = (string) $machine->asset_no;
        $this->showForm = true;
    }

    public function save(MasterDataService $masterData): void
    {
        $this->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('machines', 'code')->ignore($this->machineId)],
            'name' => ['required', 'string', 'max:255'],
            'type' => [Rule::requiredIf($this->machineId === null), Rule::enum(MachineType::class)],
            'capacityLb' => ['required', 'numeric', 'gt:0', 'max:2000'],
            'capacityKg' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'defaultLoadPct' => ['required', 'integer', 'between:1,100'],
            'assetNo' => ['nullable', 'string', 'max:100'],
        ]);
        $this->showForm = false;

        $this->attempt(function () use ($masterData) {
            $machine = $this->machineId === null
                ? new Machine(['type' => MachineType::from($this->type), 'status' => 'active'])
                : Machine::query()->findOrFail($this->machineId);
            $masterData->save($machine, [
                'code' => $this->code,
                'name' => $this->name,
                'capacity_lb' => (float) $this->capacityLb,
                'capacity_kg' => (float) $this->capacityKg,
                'default_load_pct' => (int) $this->defaultLoadPct,
                'capacity_verified' => $this->capacityVerified,
                'asset_no' => $this->assetNo ?: null,
            ], Auth::user());
            $this->showSuccess('บันทึกเครื่องแล้ว', $machine->name);
        });
    }

    public function render(): View
    {
        return view('livewire.admin.machines', [
            'machines' => Machine::query()->orderByDesc('type')->orderBy('code')->paginate($this->perPage),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset('machineId', 'code', 'name', 'type', 'capacityLb', 'capacityKg', 'defaultLoadPct', 'capacityVerified', 'assetNo');
        $this->resetValidation();
    }
}
