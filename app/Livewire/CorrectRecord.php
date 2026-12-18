<?php

namespace App\Livewire;

use App\Data\ReceiptData;
use App\Data\WashCorrectionData;
use App\Enums\Ability;
use App\Enums\LinenType;
use App\Livewire\Concerns\ShowsResult;
use App\Models\Cart;
use App\Models\DryLoad;
use App\Models\OrgUnit;
use App\Models\SoiledReceipt;
use App\Models\WashLoad;
use App\Services\CorrectionService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * The form with which a supervisor corrects a recorded receipt, wash load or dry load.
 */
class CorrectRecord extends Component
{
    use ShowsResult;

    #[Locked]
    public string $type = '';

    #[Locked]
    public ?int $recordId = null;

    public string $orgUnitId = '';

    public string $cartId = '';

    public string $linenType = '';

    public string $grossKg = '';

    public string $loadKg = '';

    public string $holdTempC = '';

    public string $holdMinutes = '';

    public string $dryKg = '';

    public string $reason = '';

    public bool $showForm = false;

    public function boot(): void
    {
        $this->authorize(Ability::ReviewRecords->value);
    }

    #[On('correct-record')]
    public function open(string $type, int $id): void
    {
        $this->reset();
        $this->resetValidation();
        $this->type = $type;
        $this->recordId = $id;

        match ($type) {
            'soiled_receipt' => $this->fillReceipt(SoiledReceipt::query()->findOrFail($id)),
            'wash_load' => $this->fillWashLoad(WashLoad::query()->findOrFail($id)),
            'dry_load' => $this->dryKg = (string) DryLoad::query()->findOrFail($id)->dry_kg,
            default => abort(404),
        };

        $this->showForm = true;
    }

    public function save(CorrectionService $corrections): void
    {
        $this->validate($this->rulesForType());
        $this->showForm = false;

        $saved = $this->attempt(fn () => match ($this->type) {
            'soiled_receipt' => $corrections->correctReceipt(
                SoiledReceipt::query()->findOrFail($this->recordId),
                new ReceiptData((int) $this->orgUnitId, (int) $this->cartId, LinenType::from($this->linenType), (float) $this->grossKg),
                $this->reason,
                Auth::user(),
            ),
            'wash_load' => $corrections->correctWashLoad(
                WashLoad::query()->findOrFail($this->recordId),
                new WashCorrectionData(LinenType::from($this->linenType), (float) $this->loadKg, (float) $this->holdTempC, (int) $this->holdMinutes),
                $this->reason,
                Auth::user(),
            ),
            'dry_load' => $corrections->correctDryLoad(
                DryLoad::query()->findOrFail($this->recordId),
                (float) $this->dryKg,
                $this->reason,
                Auth::user(),
            ),
            default => abort(404),
        });

        if ($saved) {
            $this->showSuccess('แก้ไขแล้ว', 'ระบบคำนวณผลใหม่และเก็บค่าเดิมพร้อมเหตุผลไว้แล้ว');
            $this->dispatch('record-corrected');
        }
    }

    public function render(): View
    {
        return view('livewire.correct-record', [
            'orgUnits' => $this->type === 'soiled_receipt' ? OrgUnit::query()->orderBy('code')->get() : collect(),
            'carts' => $this->type === 'soiled_receipt' ? Cart::query()->orderBy('name')->get() : collect(),
        ]);
    }

    private function fillReceipt(SoiledReceipt $receipt): void
    {
        $this->orgUnitId = (string) $receipt->org_unit_id;
        $this->cartId = (string) $receipt->cart_id;
        $this->linenType = $receipt->linen_type->value;
        $this->grossKg = (string) $receipt->gross_kg;
    }

    private function fillWashLoad(WashLoad $load): void
    {
        $this->linenType = $load->linen_type->value;
        $this->loadKg = (string) $load->load_kg;
        $this->holdTempC = (string) $load->hold_temp_c;
        $this->holdMinutes = (string) $load->hold_minutes;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rulesForType(): array
    {
        return [
            'reason' => ['required', 'string', 'max:500'],
            ...match ($this->type) {
                'soiled_receipt' => [
                    'orgUnitId' => ['required', Rule::exists('org_units', 'id')],
                    'cartId' => ['required', Rule::exists('carts', 'id')],
                    'linenType' => ['required', Rule::enum(LinenType::class)],
                    'grossKg' => ['required', 'numeric', 'gt:0', 'max:2000'],
                ],
                'wash_load' => [
                    'linenType' => ['required', Rule::enum(LinenType::class)],
                    'loadKg' => ['required', 'numeric', 'gt:0', 'max:1000'],
                    'holdTempC' => ['required', 'numeric', 'between:0,120'],
                    'holdMinutes' => ['required', 'integer', 'between:0,600'],
                ],
                'dry_load' => ['dryKg' => ['required', 'numeric', 'gt:0', 'max:1000']],
                default => [],
            },
        ];
    }
}
