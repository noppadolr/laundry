<?php

namespace App\Livewire\Scan;

use App\Data\ReceiptData;
use App\Enums\Ability;
use App\Enums\LinenType;
use App\Enums\Zone;
use App\Livewire\Concerns\ShowsResult;
use App\Models\Cart;
use App\Models\OrgUnit;
use App\Services\AttendanceService;
use App\Services\SoiledReceiptService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('รับผ้าเปื้อน')]
class ReceiveLinen extends Component
{
    use ShowsResult;

    /**
     * Whether the ward comes from a scanned label and is therefore not chosen on the page.
     */
    #[Locked]
    public bool $isScanned = false;

    public string $orgUnitId = '';

    public string $cartId = '';

    public string $linenType = '';

    public string $grossKg = '';

    public bool $showConfirm = false;

    public function boot(): void
    {
        $this->authorize(Ability::RecordWork->value);
    }

    public function mount(?OrgUnit $orgUnit = null): void
    {
        if ($orgUnit?->exists) {
            $this->isScanned = true;
            $this->orgUnitId = (string) $orgUnit->id;
            $this->updatedOrgUnitId();
        }
    }

    /**
     * Select the cart that normally serves the ward.
     */
    public function updatedOrgUnitId(): void
    {
        $cart = OrgUnit::query()->with('defaultCart')->find($this->orgUnitId)?->defaultCart;
        $this->cartId = $cart?->is_active ? (string) $cart->id : '';
    }

    public function confirm(): void
    {
        $this->validate();
        $this->showConfirm = true;
    }

    public function save(SoiledReceiptService $receipts): void
    {
        $this->validate();
        $this->showConfirm = false;

        $this->attempt(function () use ($receipts) {
            $receipt = $receipts->record(new ReceiptData(
                (int) $this->orgUnitId,
                (int) $this->cartId,
                LinenType::from($this->linenType),
                (float) $this->grossKg,
            ), Auth::user());

            $this->reset('linenType', 'grossKg');
            $this->showSuccess('บันทึกรับผ้าแล้ว', "น้ำหนักผ้าสุทธิ {$receipt->net_kg} กก.");
        });
    }

    public function render(AttendanceService $attendance): View
    {
        return view('livewire.scan.receive-linen', [
            'orgUnit' => OrgUnit::query()->find($this->orgUnitId),
            'orgUnits' => $this->isScanned ? collect() : OrgUnit::query()->where('is_active', true)->orderBy('code')->get(),
            'carts' => Cart::query()->where('is_active', true)->orderBy('name')->get(),
            'zoneIssue' => $attendance->zoneIssue(Auth::user(), Zone::Dirty),
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    protected function rules(): array
    {
        return [
            'orgUnitId' => ['required', Rule::exists('org_units', 'id')],
            'cartId' => ['required', Rule::exists('carts', 'id')],
            'linenType' => ['required', Rule::enum(LinenType::class)],
            'grossKg' => ['required', 'numeric', 'gt:0', 'max:2000'],
        ];
    }
}
