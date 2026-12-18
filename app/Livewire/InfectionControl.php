<?php

namespace App\Livewire;

use App\Enums\Ability;
use App\Enums\WashLoadStatus;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\ShowsResult;
use App\Models\ReviewFlag;
use App\Models\WashLoad;
use App\Models\WashProgram;
use App\Services\WashProgramService;
use App\Support\RecordSummary;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('งานควบคุมการติดเชื้อ')]
class InfectionControl extends Component
{
    use HasPerPage, ShowsResult;

    #[Locked]
    public ?int $programId = null;

    /**
     * The criteria shown when the approval was opened.
     *
     * @var array{min_temp_c?: float, min_hold_minutes?: int, allow_infectious?: bool}
     */
    #[Locked]
    public array $seenCriteria = [];

    public string $reason = '';

    public bool $showApprove = false;

    public bool $showRevoke = false;

    public function boot(): void
    {
        $this->authorize(Ability::ApprovePrograms->value);
    }

    public function confirmApprove(int $programId): void
    {
        $this->openProgram($programId);
        $this->showApprove = true;
    }

    public function approve(WashProgramService $programs): void
    {
        $this->showApprove = false;

        $this->attempt(function () use ($programs) {
            $seen = WashProgram::query()->findOrFail($this->programId)->fill($this->seenCriteria);
            $programs->approve($seen, Auth::user());
            $this->showSuccess('อนุมัติโปรแกรมแล้ว', $seen->name);
        });
    }

    public function confirmRevoke(int $programId): void
    {
        $this->openProgram($programId);
        $this->showRevoke = true;
    }

    public function revoke(WashProgramService $programs): void
    {
        $this->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->showRevoke = false;

        $this->attempt(function () use ($programs) {
            $programs->revoke(WashProgram::query()->findOrFail($this->programId), $this->reason, Auth::user());
            $this->showSuccess('ยกเลิกการอนุมัติแล้ว', 'เริ่มซักด้วยโปรแกรมนี้ไม่ได้จนกว่าจะอนุมัติใหม่');
        });
    }

    public function render(): View
    {
        return view('livewire.infection-control', [
            'programs' => WashProgram::query()->with('approver')->orderByRaw('approved_at is not null')->orderBy('name')->get(),
            'urgentFlags' => ReviewFlag::query()
                ->with(['reviewer', 'reviewable' => fn (MorphTo $morphTo) => $morphTo->morphWith(RecordSummary::RELATIONS)])
                ->where('is_urgent', true)
                ->whereNull('reviewed_at')
                ->orderBy('created_at')
                ->paginate($this->perPage, pageName: 'urgentPage'),
            'failedLoads' => WashLoad::query()
                ->with(['machine', 'program'])
                ->whereIn('status', [WashLoadStatus::Hold, WashLoadStatus::Rewashed])
                ->latest('ended_at')
                ->paginate($this->perPage),
        ]);
    }

    private function openProgram(int $programId): void
    {
        $program = WashProgram::query()->findOrFail($programId);
        $this->resetValidation();
        $this->reason = '';
        $this->programId = $program->id;
        $this->seenCriteria = [
            'min_temp_c' => $program->min_temp_c,
            'min_hold_minutes' => $program->min_hold_minutes,
            'allow_infectious' => $program->allow_infectious,
        ];
    }
}
