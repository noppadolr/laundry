<?php

namespace App\Livewire;

use App\Enums\Ability;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\ShowsResult;
use App\Models\ReviewFlag;
use App\Services\ReviewService;
use App\Support\RecordSummary;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('รายการที่ต้องตรวจ')]
class Reviews extends Component
{
    use HasPerPage, ShowsResult;

    #[Url]
    public string $show = 'open';

    #[Locked]
    public ?int $flagId = null;

    public string $note = '';

    public bool $showForm = false;

    public function boot(): void
    {
        $this->authorize(Ability::ReviewRecords->value);
    }

    public function updatedShow(): void
    {
        $this->resetPage();
    }

    public function review(int $flagId): void
    {
        $this->flagId = ReviewFlag::query()->findOrFail($flagId)->id;
        $this->note = '';
        $this->resetValidation();
        $this->showForm = true;
    }

    public function resolve(ReviewService $reviews): void
    {
        $this->validate(['note' => ['nullable', 'string', 'max:500']]);
        $this->showForm = false;

        $this->attempt(function () use ($reviews) {
            $reviews->resolve(ReviewFlag::query()->findOrFail($this->flagId), Auth::user(), $this->note ?: null);
            $this->showSuccess('บันทึกผลตรวจแล้ว');
        });
    }

    #[On('record-corrected')]
    public function render(): View
    {
        return view('livewire.reviews', [
            'flags' => ReviewFlag::query()
                ->with(['reviewer', 'reviewable' => fn (MorphTo $morphTo) => $morphTo->morphWith(RecordSummary::RELATIONS)])
                ->when($this->show === 'done', fn ($query) => $query->whereNotNull('reviewed_at')->orderByDesc('reviewed_at'))
                ->when($this->show !== 'done', fn ($query) => $query->whereNull('reviewed_at')->orderByDesc('is_urgent')->orderBy('created_at'))
                ->orderBy('id')
                ->paginate($this->perPage),
        ]);
    }
}
