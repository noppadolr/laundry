<?php

namespace App\Livewire\Stock;

use App\Enums\Ability;
use App\Enums\DisposalReason;
use App\Enums\LinenRequestStatus;
use App\Exceptions\BusinessRuleException;
use App\Livewire\Concerns\HasDateRange;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\ShowsResult;
use App\Models\LinenRequest;
use App\Models\OrgUnit;
use App\Models\StockMovement;
use App\Services\MasterDataService;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('คลังผ้า')]
class Overview extends Component
{
    use HasDateRange, HasPerPage, ShowsResult;

    public string $kg = '';

    public string $totalCost = '';

    public string $disposalReason = '';

    public string $note = '';

    #[Locked]
    public ?int $orgUnitId = null;

    public string $parKg = '';

    public bool $showPurchase = false;

    public bool $showDisposal = false;

    public bool $showCount = false;

    public bool $showPar = false;

    public function boot(): void
    {
        $this->authorize(Ability::ViewStock->value);
    }

    public function mount(): void
    {
        $this->ensureDateRange(7);
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['from', 'to'], true)) {
            $this->ensureDateRange(7);
            $this->resetPage();
        }
    }

    public function openPurchase(): void
    {
        $this->authorize(Ability::RecordStock->value);
        $this->resetForm();
        $this->showPurchase = true;
    }

    public function purchase(StockService $stock): void
    {
        $this->authorize(Ability::RecordStock->value);
        $this->validate([
            'kg' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'totalCost' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $this->showPurchase = false;

        $this->attempt(function () use ($stock) {
            $stock->purchase((float) $this->kg, $this->totalCost === '' ? null : (float) $this->totalCost, $this->note ?: null, Auth::user());
            $this->showSuccess('รับผ้าใหม่เข้าคลังแล้ว', "{$this->kg} กก.");
        });
    }

    public function openDisposal(): void
    {
        $this->authorize(Ability::RecordStock->value);
        $this->resetForm();
        $this->showDisposal = true;
    }

    public function dispose(StockService $stock): void
    {
        $this->authorize(Ability::RecordStock->value);
        $this->validate([
            'kg' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'disposalReason' => ['required', Rule::enum(DisposalReason::class)],
            'note' => [Rule::requiredIf($this->disposalReason === DisposalReason::Other->value), 'nullable', 'string', 'max:500'],
        ]);
        $this->showDisposal = false;

        $this->attempt(function () use ($stock) {
            $stock->dispose((float) $this->kg, DisposalReason::from($this->disposalReason), $this->note ?: null, Auth::user());
            $this->showSuccess('จำหน่ายผ้าออกแล้ว', "{$this->kg} กก.");
        });
    }

    public function openCount(): void
    {
        $this->authorize(Ability::ManageStock->value);
        $this->resetForm();
        $this->showCount = true;
    }

    /**
     * Save a count. The form stays open when the difference still needs a reason.
     */
    public function count(StockService $stock): void
    {
        $this->authorize(Ability::ManageStock->value);
        $this->validate([
            'kg' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $movement = $stock->count((float) $this->kg, $this->note ?: null, Auth::user());
        } catch (BusinessRuleException $exception) {
            $this->addError('note', $exception->getMessage());

            return;
        }

        $this->showCount = false;
        $this->showSuccess('บันทึกตรวจนับแล้ว', 'ส่วนต่าง '.number_format($movement->kg, 2).' กก.');
    }

    public function editPar(int $orgUnitId): void
    {
        $this->authorize(Ability::ManageStock->value);
        $this->resetForm();
        $unit = OrgUnit::query()->findOrFail($orgUnitId);
        $this->orgUnitId = $unit->id;
        $this->parKg = (string) $unit->par_kg;
        $this->showPar = true;
    }

    public function savePar(MasterDataService $masterData): void
    {
        $this->authorize(Ability::ManageStock->value);
        $this->validate(['parKg' => ['nullable', 'numeric', 'gt:0', 'max:10000']]);
        $this->showPar = false;

        $unit = $masterData->save(
            OrgUnit::query()->findOrFail($this->orgUnitId),
            ['par_kg' => $this->parKg === '' ? null : (float) $this->parKg],
            Auth::user(),
        );
        $this->showSuccess('บันทึก par แล้ว', $unit->name);
    }

    public function render(StockService $stock): View
    {
        $range = $this->dateTimeRange();

        return view('livewire.stock.overview', [
            'balance' => $stock->balance(),
            'value' => $stock->value(),
            'totalPar' => (float) OrgUnit::query()->where('is_active', true)->sum('par_kg'),
            'pendingCount' => LinenRequest::query()->where('status', LinenRequestStatus::Pending)->count(),
            'summary' => $stock->summary(...$range),
            'movements' => StockMovement::query()
                ->with(['recorder', 'dryLoad.machine', 'linenRequest.orgUnit'])
                ->whereBetween('recorded_at', $range)
                ->latest('id')
                ->paginate($this->perPage),
            'selectedUnit' => $this->orgUnitId === null ? null : OrgUnit::query()->find($this->orgUnitId),
            'canRecord' => Auth::user()->can(Ability::RecordStock->value),
            'canManage' => Auth::user()->can(Ability::ManageStock->value),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset('kg', 'totalCost', 'disposalReason', 'note', 'orgUnitId', 'parKg');
        $this->resetValidation();
    }
}
