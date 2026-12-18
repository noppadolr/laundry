<?php

namespace App\Livewire\Admin;

use App\Data\WashProgramData;
use App\Enums\Ability;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\ShowsResult;
use App\Models\WashProgram;
use App\Services\WashProgramService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('โปรแกรมซัก')]
class Programs extends Component
{
    use HasPerPage, ShowsResult;

    #[Locked]
    public ?int $programId = null;

    public string $name = '';

    public string $minTempC = '';

    public string $minHoldMinutes = '';

    public bool $allowInfectious = false;

    public bool $showForm = false;

    public function boot(): void
    {
        $this->authorize(Ability::ManagePrograms->value);
    }

    public function add(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $programId): void
    {
        $this->resetForm();
        $program = WashProgram::query()->findOrFail($programId);
        $this->programId = $program->id;
        $this->name = $program->name;
        $this->minTempC = (string) $program->min_temp_c;
        $this->minHoldMinutes = (string) $program->min_hold_minutes;
        $this->allowInfectious = $program->allow_infectious;
        $this->showForm = true;
    }

    public function save(WashProgramService $programs): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('wash_programs', 'name')->ignore($this->programId)],
            'minTempC' => ['required', 'numeric', 'between:1,99.9'],
            'minHoldMinutes' => ['required', 'integer', 'between:1,600'],
        ], attributes: ['minTempC' => 'อุณหภูมิต่ำสุด', 'minHoldMinutes' => 'เวลาคงอุณหภูมิ']);
        $this->showForm = false;

        $this->attempt(function () use ($programs) {
            $program = $programs->save(
                new WashProgramData($this->name, (float) $this->minTempC, (int) $this->minHoldMinutes, $this->allowInfectious),
                Auth::user(),
                $this->programId === null ? null : WashProgram::query()->findOrFail($this->programId),
            );
            $this->showSuccess('บันทึกโปรแกรมแล้ว', $program->isApproved() ? '' : 'ใช้งานได้เมื่อพยาบาล IC อนุมัติ');
        });
    }

    public function render(): View
    {
        return view('livewire.admin.programs', [
            'programs' => WashProgram::query()->with('approver')->orderBy('name')->paginate($this->perPage),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset('programId', 'name', 'minTempC', 'minHoldMinutes', 'allowInfectious');
        $this->resetValidation();
    }
}
