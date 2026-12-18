<?php

namespace App\Livewire\Admin;

use App\Enums\Ability;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\ShowsResult;
use App\Models\Shift;
use App\Services\MasterDataService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('เวร')]
class Shifts extends Component
{
    use HasPerPage, ShowsResult;

    #[Locked]
    public ?int $shiftId = null;

    public string $name = '';

    public string $startTime = '';

    public string $endTime = '';

    public bool $showForm = false;

    public function boot(): void
    {
        $this->authorize(Ability::ManageSystem->value);
    }

    public function add(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $shiftId): void
    {
        $this->resetForm();
        $shift = Shift::query()->findOrFail($shiftId);
        $this->shiftId = $shift->id;
        $this->name = $shift->name;
        $this->startTime = substr($shift->start_time, 0, 5);
        $this->endTime = substr($shift->end_time, 0, 5);
        $this->showForm = true;
    }

    public function save(MasterDataService $masterData): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('shifts', 'name')->ignore($this->shiftId)],
            'startTime' => ['required', 'date_format:H:i'],
            'endTime' => ['required', 'date_format:H:i', 'different:startTime'],
        ], attributes: ['startTime' => 'เวลาเริ่ม', 'endTime' => 'เวลาเลิก']);
        $this->showForm = false;

        $this->attempt(function () use ($masterData) {
            $shift = $this->shiftId === null ? new Shift : Shift::query()->findOrFail($this->shiftId);
            $masterData->save($shift, [
                'name' => $this->name,
                'start_time' => $this->startTime,
                'end_time' => $this->endTime,
            ], Auth::user());
            $this->showSuccess('บันทึกเวรแล้ว', $shift->name);
        });
    }

    public function render(): View
    {
        return view('livewire.admin.shifts', ['shifts' => Shift::query()->orderBy('start_time')->paginate($this->perPage)]);
    }

    private function resetForm(): void
    {
        $this->reset('shiftId', 'name', 'startTime', 'endTime');
        $this->resetValidation();
    }
}
