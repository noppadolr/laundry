<?php

namespace App\Livewire\Scan;

use App\Data\StartWashData;
use App\Enums\Ability;
use App\Enums\LinenType;
use App\Enums\MachineStatus;
use App\Enums\MachineType;
use App\Enums\WashLoadStatus;
use App\Enums\Zone;
use App\Livewire\Concerns\ShowsResult;
use App\Models\Machine;
use App\Models\WashLoad;
use App\Models\WashProgram;
use App\Services\AttendanceService;
use App\Services\WashLoadService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Starts, finishes or rewashes a load, depending on the state of the washer.
 */
class WashStation extends Component
{
    use ShowsResult;

    #[Locked]
    public int $machineId;

    /**
     * The running or failed load that the page shows. It protects against acting on a load the user never saw.
     */
    #[Locked]
    public ?int $openLoadId = null;

    public string $linenType = '';

    public string $programId = '';

    public string $loadKg = '';

    public string $holdTempC = '';

    public string $holdMinutes = '';

    public string $reason = '';

    public string $targetMachineId = '';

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

    public function updatedLinenType(): void
    {
        $this->selectDefaultProgram(LinenType::tryFrom($this->linenType));
    }

    public function confirmStart(): void
    {
        $this->authorize(Ability::RecordWork->value);
        $this->validate($this->startRules());
        $this->showConfirm = true;
    }

    public function start(WashLoadService $washLoads): void
    {
        $this->authorize(Ability::RecordWork->value);
        $this->validate($this->startRules());
        $this->showConfirm = false;

        if ($this->pageIsOutdated()) {
            return;
        }

        $this->attempt(function () use ($washLoads) {
            $washLoads->start($this->startData($this->machineId), Auth::user());
            $this->sendResultToNextPage(true, 'เริ่มซักแล้ว', $this->machine()->name.' เมื่อเครื่องหยุด ให้แตะเครื่องนี้หรือสแกน QR เพื่อจบรอบ');
            $this->redirectRoute('machines.board', navigate: true);
        });
    }

    public function confirmFinish(): void
    {
        $this->authorize(Ability::RecordWork->value);
        $this->validate($this->finishRules());
        $this->showConfirm = true;
    }

    public function finish(WashLoadService $washLoads): void
    {
        $this->authorize(Ability::RecordWork->value);
        $this->validate($this->finishRules());
        $this->showConfirm = false;

        $this->attempt(function () use ($washLoads) {
            $load = $washLoads->finish(
                WashLoad::query()->findOrFail($this->openLoadId),
                (float) $this->holdTempC,
                (int) $this->holdMinutes,
                Auth::user(),
            );
            $machineName = $this->machine()->name;

            $load->status === WashLoadStatus::Passed
                ? $this->sendResultToNextPage(true, 'ผ่านเกณฑ์', "{$machineName} นำผ้าไปอบได้")
                : $this->sendResultToNextPage(false, 'ไม่ผ่านเกณฑ์', "{$machineName} ห้ามนำผ้าไปอบ ต้องซักซ้ำผ้าชุดนี้ก่อนรับชุดใหม่");

            $this->redirectRoute('machines.board', navigate: true);
        });
    }

    public function cancel(WashLoadService $washLoads): void
    {
        $this->authorize(Ability::ReviewRecords->value);
        $this->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->showCancel = false;

        $this->attempt(function () use ($washLoads) {
            $washLoads->cancel(WashLoad::query()->findOrFail($this->openLoadId), $this->reason, Auth::user());
            $this->prepareForm();
            $this->showSuccess('ยกเลิกรอบซักแล้ว');
        });
    }

    /**
     * Rewash the failed load in another washer while this one cannot be used.
     */
    public function rewashElsewhere(WashLoadService $washLoads): void
    {
        $this->authorize(Ability::ReviewRecords->value);
        $this->validate([
            'programId' => ['required', Rule::exists('wash_programs', 'id')],
            'targetMachineId' => ['required', Rule::exists('machines', 'id')],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->attempt(function () use ($washLoads) {
            $washLoads->rewashElsewhere(
                WashLoad::query()->findOrFail($this->openLoadId),
                $this->startData((int) $this->targetMachineId),
                $this->reason,
                Auth::user(),
            );
            $this->prepareForm();
            $this->showSuccess('ย้ายไปซักซ้ำเครื่องอื่นแล้ว');
        });
    }

    public function render(AttendanceService $attendance): View
    {
        $load = $this->openLoad()?->load(['program', 'starter']);
        $linenType = $load->linen_type ?? LinenType::tryFrom($this->linenType);

        return view('livewire.scan.wash-station', [
            'machine' => $this->machine(),
            'load' => $load,
            'programs' => $this->usablePrograms($linenType),
            'canRecord' => Auth::user()->can(Ability::RecordWork->value),
            'canSupervise' => Auth::user()->can(Ability::ReviewRecords->value),
            'zoneIssue' => $attendance->zoneIssue(Auth::user(), ...($load?->status === WashLoadStatus::Running ? [Zone::Dirty, Zone::Clean] : [Zone::Dirty])),
            'otherWashers' => $load?->status === WashLoadStatus::Hold && ! $this->machine()->isActive()
                ? Machine::query()->where('type', MachineType::Washer)->where('status', MachineStatus::Active)->orderBy('code')->get()
                : collect(),
        ]);
    }

    private function machine(): Machine
    {
        return Machine::query()->findOrFail($this->machineId);
    }

    /**
     * Get the running load, or else the failed load that waits for its rewash.
     */
    private function openLoad(): ?WashLoad
    {
        $machine = $this->machine();

        return $machine->runningWashLoad()->first() ?? $machine->heldWashLoad()->first();
    }

    /**
     * Fill in only the values that may be assumed. Measured values always start empty.
     */
    private function prepareForm(): void
    {
        $this->reset('linenType', 'programId', 'loadKg', 'holdTempC', 'holdMinutes', 'reason', 'targetMachineId');
        $this->resetValidation();

        $load = $this->openLoad();
        $this->openLoadId = $load?->id;

        if ($load === null) {
            $this->loadKg = (string) $this->machine()->defaultLoadKg();
        } elseif ($load->status === WashLoadStatus::Hold) {
            $this->linenType = $load->linen_type->value;
            $this->loadKg = (string) $load->load_kg;
            $this->selectDefaultProgram($load->linen_type);
        }
    }

    /**
     * Refresh the page when another device changed the machine in the meantime.
     */
    private function pageIsOutdated(): bool
    {
        if ($this->openLoad()?->id === $this->openLoadId) {
            return false;
        }

        $this->prepareForm();
        $this->showFailure('สถานะเครื่องเปลี่ยนไปแล้ว', 'มีผู้อื่นบันทึกเครื่องนี้ กรุณาตรวจข้อมูลบนหน้าอีกครั้ง');

        return true;
    }

    private function selectDefaultProgram(?LinenType $linenType): void
    {
        $program = $this->usablePrograms($linenType)
            ->sortBy(fn (WashProgram $program) => $program->allow_infectious !== ($linenType === LinenType::Infectious))
            ->first();

        $this->programId = (string) $program?->id;
    }

    /**
     * @return Collection<int, WashProgram>
     */
    private function usablePrograms(?LinenType $linenType): Collection
    {
        if ($linenType === null) {
            return collect();
        }

        return WashProgram::query()->whereNotNull('approved_at')->orderBy('name')->get()
            ->filter(fn (WashProgram $program) => $program->accepts($linenType))
            ->values()
            ->toBase();
    }

    private function startData(int $machineId): StartWashData
    {
        return new StartWashData(
            $machineId,
            (int) $this->programId,
            LinenType::tryFrom($this->linenType),
            (float) $this->loadKg,
        );
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function startRules(): array
    {
        return [
            'linenType' => ['required', Rule::enum(LinenType::class)],
            'programId' => ['required', Rule::exists('wash_programs', 'id')],
            'loadKg' => ['required', 'numeric', 'gt:0', 'max:1000'],
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function finishRules(): array
    {
        return [
            'holdTempC' => ['required', 'numeric', 'between:0,120'],
            'holdMinutes' => ['required', 'integer', 'between:0,600'],
        ];
    }
}
