<?php

namespace App\Livewire;

use App\Enums\Ability;
use App\Livewire\Concerns\HasDateRange;
use App\Livewire\Concerns\HasPerPage;
use App\Services\DashboardService;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    use HasDateRange, HasPerPage;

    public const MAX_DAYS = 366;

    public function boot(): void
    {
        $this->authorize(Ability::ViewDashboard->value);
    }

    public function mount(): void
    {
        $this->limitRange();
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['from', 'to'], true)) {
            $this->limitRange();
            $this->resetPage();
        }
    }

    public function render(DashboardService $dashboard): View
    {
        $report = $dashboard->report($this->from, $this->to);
        $days = collect($report->days)->reverse();
        $page = $this->getPage();

        return view('livewire.dashboard', [
            'report' => $report,
            'total' => $report->total,
            'target' => $report->total->productivityTarget() ?? $dashboard->targetOn($this->to),
            'days' => new LengthAwarePaginator($days->forPage($page, $this->perPage), $days->count(), $this->perPage, $page),
            'canExport' => Auth::user()->can(Ability::ExportDashboard->value),
        ]);
    }

    private function limitRange(): void
    {
        $this->ensureDateRange(7);

        if (Carbon::parse($this->from)->diffInDays($this->to) >= self::MAX_DAYS) {
            $this->from = Carbon::parse($this->to)->subDays(self::MAX_DAYS - 1)->toDateString();
        }
    }
}
