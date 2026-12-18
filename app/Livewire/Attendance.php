<?php

namespace App\Livewire;

use App\Data\AttendanceData;
use App\Enums\Ability;
use App\Enums\SettingKey;
use App\Enums\UserRole;
use App\Enums\Zone;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\ShowsResult;
use App\Models\Shift;
use App\Models\ShiftAttendance;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('ลงเวร')]
class Attendance extends Component
{
    use HasPerPage, ShowsResult;

    #[Url]
    public string $date = '';

    #[Locked]
    public ?int $attendanceId = null;

    public string $userId = '';

    public string $shiftId = '';

    public string $zone = '';

    public string $regularHours = '';

    public string $otHours = '0';

    public string $reason = '';

    public bool $showForm = false;

    public bool $showDelete = false;

    public bool $showCopy = false;

    public function boot(): void
    {
        $this->authorize(Ability::ManageAttendance->value);
    }

    public function mount(): void
    {
        $this->updatedDate();
    }

    public function updatedDate(): void
    {
        if (! Carbon::canBeCreatedFromFormat($this->date, 'Y-m-d')) {
            $this->date = today()->toDateString();
        }

        $this->resetPage();
    }

    public function add(SettingService $settings): void
    {
        $this->resetForm();
        $this->regularHours = (string) $settings->valueOn(SettingKey::ProductiveHoursPerDay, $this->date);
        $this->showForm = true;
    }

    public function edit(int $attendanceId): void
    {
        $attendance = ShiftAttendance::query()->findOrFail($attendanceId);
        $this->resetForm();
        $this->attendanceId = $attendance->id;
        $this->userId = (string) $attendance->user_id;
        $this->shiftId = (string) $attendance->shift_id;
        $this->zone = $attendance->zone->value;
        $this->regularHours = (string) $attendance->regular_hours;
        $this->otHours = (string) $attendance->ot_hours;
        $this->showForm = true;
    }

    public function save(AttendanceService $service): void
    {
        $this->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'userId' => ['required', Rule::exists('users', 'id')->whereIn('role', $this->workerRoles())],
            'shiftId' => ['required', Rule::exists('shifts', 'id')],
            'zone' => ['required', Rule::enum(Zone::class)],
            'regularHours' => ['required', 'numeric', 'between:0,24'],
            'otHours' => ['required', 'numeric', 'between:0,24'],
            'reason' => $this->reasonRules(),
        ]);

        $this->showForm = false;

        $this->attempt(function () use ($service) {
            $service->save(new AttendanceData(
                (int) $this->userId,
                $this->date,
                (int) $this->shiftId,
                Zone::from($this->zone),
                (float) $this->regularHours,
                (float) $this->otHours,
            ), Auth::user(), $this->attendanceId ? ShiftAttendance::query()->findOrFail($this->attendanceId) : null, $this->reason);
            $this->showSuccess('บันทึกเวรแล้ว');
        });
    }

    public function confirmDelete(int $attendanceId): void
    {
        $this->resetForm();
        $this->attendanceId = ShiftAttendance::query()->findOrFail($attendanceId)->id;
        $this->showDelete = true;
    }

    public function delete(AttendanceService $service): void
    {
        $this->validate(['reason' => $this->reasonRules()]);
        $this->showDelete = false;

        $this->attempt(function () use ($service) {
            $service->delete(ShiftAttendance::query()->findOrFail($this->attendanceId), Auth::user(), $this->reason);
            $this->showSuccess('นำออกจากเวรแล้ว');
        });
    }

    public function confirmCopy(): void
    {
        $this->resetForm();
        $this->showCopy = true;
    }

    public function copy(AttendanceService $service): void
    {
        $this->validate(['date' => ['required', 'date_format:Y-m-d'], 'reason' => $this->reasonRules()]);
        $this->showCopy = false;

        $this->attempt(function () use ($service) {
            $count = $service->copyFromPreviousDay($this->date, Auth::user(), $this->reason);
            $this->showSuccess('คัดลอกเวรแล้ว', "เพิ่ม {$count} รายการ กรุณาตรวจเขตและ OT อีกครั้ง");
        });
    }

    public function render(): View
    {
        $rows = ShiftAttendance::query()->whereDate('work_date', $this->date);

        return view('livewire.attendance', [
            'totalHours' => (float) (clone $rows)->sum('regular_hours') + (float) (clone $rows)->sum('ot_hours'),
            'attendances' => $rows->with(['user', 'shift'])->orderBy('shift_id')->orderBy('id')->paginate($this->perPage),
            'users' => User::query()->whereIn('role', $this->workerRoles())->where('is_active', true)->orderBy('name')->get(),
            'shifts' => Shift::query()->orderBy('start_time')->get(),
            'isPast' => $this->isPast(),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset('attendanceId', 'userId', 'shiftId', 'zone', 'regularHours', 'otHours', 'reason');
        $this->resetValidation();
    }

    private function isPast(): bool
    {
        return $this->date < today()->toDateString();
    }

    /**
     * @return array<int, mixed>
     */
    private function reasonRules(): array
    {
        return [Rule::requiredIf($this->isPast()), 'string', 'max:500'];
    }

    /**
     * @return array<int, string>
     */
    private function workerRoles(): array
    {
        return [UserRole::Staff->value, UserRole::Supervisor->value];
    }
}
