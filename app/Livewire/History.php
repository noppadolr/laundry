<?php

namespace App\Livewire;

use App\Enums\Ability;
use App\Livewire\Concerns\HasDateRange;
use App\Livewire\Concerns\HasPerPage;
use App\Models\AuditLog;
use App\Models\DryLoad;
use App\Models\SoiledReceipt;
use App\Models\WashLoad;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('ประวัติ')]
class History extends Component
{
    use HasDateRange, HasPerPage;

    public const TABS = ['wash' => 'ซัก', 'receipts' => 'รับผ้า', 'dry' => 'อบ', 'changes' => 'การแก้ไข'];

    #[Url]
    public string $tab = 'wash';

    public function boot(): void
    {
        $this->authorize(Ability::ViewHistory->value);
    }

    public function mount(): void
    {
        $this->ensureDateRange(7);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['from', 'to', 'tab'], true)) {
            $this->ensureDateRange(7);
            $this->resetPage();
        }
    }

    #[On('record-corrected')]
    public function render(): View
    {
        $range = $this->dateTimeRange();

        $records = match ($this->tab) {
            'receipts' => SoiledReceipt::query()->with(['orgUnit', 'recorder'])->whereBetween('received_at', $range)->latest('received_at'),
            'dry' => DryLoad::query()->with(['machine', 'starter', 'finisher', 'washLoads.machine'])->whereBetween('started_at', $range)->latest('started_at'),
            'changes' => AuditLog::query()->with('user')
                ->whereIn('auditable_type', ['soiled_receipt', 'wash_load', 'dry_load', 'shift_attendance', 'linen_request'])
                ->whereBetween('created_at', $range)->latest(),
            default => WashLoad::query()->with(['machine', 'program', 'starter', 'finisher', 'rewashOf'])->whereBetween('started_at', $range)->latest('started_at'),
        };

        return view('livewire.history', [
            'records' => $records->latest('id')->paginate($this->perPage),
            'tabs' => self::TABS,
            'canCorrect' => Auth::user()->can(Ability::ReviewRecords->value),
        ]);
    }
}
