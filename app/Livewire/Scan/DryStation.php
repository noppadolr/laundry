<?php

namespace App\Livewire\Scan;

use App\Data\StartDryData;
use App\Enums\Ability;
use App\Enums\WashLoadStatus;
use App\Enums\Zone;
use App\Livewire\Concerns\ShowsResult;
use App\Models\DryLoad;
use App\Models\Machine;
use App\Models\WashLoad;
use App\Services\AttendanceService;
use App\Services\DryLoadService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Starts or finishes a dry load, depending on the state of the dryer.
 */
class DryStation extends Component
{
    use ShowsResult;

    #[Locked]
    public int $machineId;

    #[Locked]
    public ?int $openLoadId = null;

    /**
     * @var array<int, string>
     */
    public array $washLoadIds = [];

    /**
     * Whether "all" or "part" of each selected wash load was moved out, keyed by its ID.
     *
     * @var array<int, string>
     */
    public array $moved = [];

    public string $dryKg = '';

    public string $reason = '';

    public bool $showConfirm = false;

    public bool $showCancel = false;

    public function boot(): void
    {
        $this->authorize(Ability::ViewBoard->value);
    }

    public function mount(int $machineId): void
    {
        $this->machineId = $machineId;
        $this->prepareForm();
    }

    public function confirmStart(): void
    {
        $this->authorize(Ability::RecordWork->value);
        $this->validateStart();
        $this->showConfirm = true;
    }

    public function start(DryLoadService $dryLoads): void
    {
        $this->authorize(Ability::RecordWork->value);
        $this->validateStart();
        $this->showConfirm = false;

        $this->attempt(function () use ($dryLoads) {
            $washLoads = [];

            foreach ($this->washLoadIds as $id) {
                $washLoads[(int) $id] = $this->moved[(int) $id] === 'all';
            }

            $dryLoads->start(new StartDryData($this->machineId, $washLoads), Auth::user());
            $this->sendResultToNextPage(true, 'เริ่มอบแล้ว', $this->machine()->name.' เมื่ออบเสร็จ ให้แตะเครื่องนี้หรือสแกน QR เพื่อบันทึกน้ำหนักผ้าแห้ง');
            $this->redirectRoute('machines.board', navigate: true);
        });
    }

    public function confirmFinish(): void
    {
        $this->authorize(Ability::RecordWork->value);
        $this->validate($this->finishRules());
        $this->showConfirm = true;
    }

    public function finish(DryLoadService $dryLoads): void
    {
        $this->authorize(Ability::RecordWork->value);
        $this->validate($this->finishRules());
        $this->showConfirm = false;

        $this->attempt(function () use ($dryLoads) {
            $load = $dryLoads->finish(DryLoad::query()->findOrFail($this->openLoadId), (float) $this->dryKg, Auth::user());
            $this->sendResultToNextPage(true, 'จบรอบอบแล้ว', "{$this->machine()->name} ผ้าแห้ง {$load->dry_kg} กก.");
            $this->redirectRoute('machines.board', navigate: true);
        });
    }

    public function cancel(DryLoadService $dryLoads): void
    {
        $this->authorize(Ability::ReviewRecords->value);
        $this->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->showCancel = false;

        $this->attempt(function () use ($dryLoads) {
            $dryLoads->cancel(DryLoad::query()->findOrFail($this->openLoadId), $this->reason, Auth::user());
            $this->prepareForm();
            $this->showSuccess('ยกเลิกรอบอบแล้ว', 'ผ้ากลับไปรออบตามเดิม');
        });
    }

    public function render(AttendanceService $attendance): View
    {
        return view('livewire.scan.dry-station', [
            'machine' => $this->machine(),
            'load' => $this->openLoad()?->load(['starter', 'washLoads.machine']),
            'waiting' => $this->waitingLoads(),
            'canRecord' => Auth::user()->can(Ability::RecordWork->value),
            'canSupervise' => Auth::user()->can(Ability::ReviewRecords->value),
            'zoneIssue' => $attendance->zoneIssue(Auth::user(), Zone::Clean),
        ]);
    }

    private function machine(): Machine
    {
        return Machine::query()->findOrFail($this->machineId);
    }

    private function openLoad(): ?DryLoad
    {
        return $this->machine()->runningDryLoad()->first();
    }

    /**
     * @return Collection<int, WashLoad>
     */
    private function waitingLoads(): Collection
    {
        return WashLoad::query()->where('status', WashLoadStatus::Passed)->with('machine')->orderBy('ended_at')->orderBy('id')->get();
    }

    /**
     * Select the load that has waited the longest. The dry weight always starts empty.
     */
    private function prepareForm(): void
    {
        $this->reset('washLoadIds', 'moved', 'dryKg', 'reason');
        $this->resetValidation();
        $this->openLoadId = $this->openLoad()?->id;

        if ($this->openLoadId === null) {
            $this->washLoadIds = $this->waitingLoads()->take(1)->map(fn (WashLoad $load) => (string) $load->id)->all();
        }
    }

    private function validateStart(): void
    {
        $rules = [
            'washLoadIds' => ['required', 'array', 'min:1'],
            'washLoadIds.*' => ['integer', 'distinct', Rule::exists('wash_loads', 'id')],
        ];
        $messages = [];

        foreach ($this->washLoadIds as $id) {
            $rules['moved.'.(int) $id] = ['required', Rule::in(['all', 'part'])];
            $messages['moved.'.(int) $id.'.required'] = 'กรุณาระบุว่าย้ายผ้าออกหมดหรือยัง';
        }

        $this->validate($rules, $messages);
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function finishRules(): array
    {
        return ['dryKg' => ['required', 'numeric', 'gt:0', 'max:1000']];
    }
}
