<?php

namespace App\Livewire\Admin;

use App\Enums\Ability;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\ShowsResult;
use App\Models\Cart;
use App\Models\OrgUnit;
use App\Services\MasterDataService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('หอผู้ป่วย')]
class OrgUnits extends Component
{
    use HasPerPage, ShowsResult, WithFileUploads;

    #[Locked]
    public ?int $orgUnitId = null;

    public string $code = '';

    public string $name = '';

    public string $defaultCartId = '';

    public bool $isActive = true;

    public ?TemporaryUploadedFile $file = null;

    public bool $showForm = false;

    public bool $showImport = false;

    public function boot(): void
    {
        $this->authorize(Ability::ManageSystem->value);
    }

    public function add(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $orgUnitId): void
    {
        $this->resetForm();
        $unit = OrgUnit::query()->findOrFail($orgUnitId);
        $this->orgUnitId = $unit->id;
        $this->code = $unit->code;
        $this->name = $unit->name;
        $this->defaultCartId = (string) $unit->default_cart_id;
        $this->isActive = $unit->is_active;
        $this->showForm = true;
    }

    public function save(MasterDataService $masterData): void
    {
        $this->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('org_units', 'code')->ignore($this->orgUnitId)],
            'name' => ['required', 'string', 'max:255'],
            'defaultCartId' => ['nullable', Rule::exists('carts', 'id')],
        ]);
        $this->showForm = false;

        $this->attempt(function () use ($masterData) {
            $unit = $this->orgUnitId === null ? new OrgUnit : OrgUnit::query()->findOrFail($this->orgUnitId);
            $masterData->save($unit, [
                'code' => $this->code,
                'name' => $this->name,
                'default_cart_id' => $this->defaultCartId === '' ? null : (int) $this->defaultCartId,
                'is_active' => $this->isActive,
            ], Auth::user());
            $this->showSuccess('บันทึกหอแล้ว', $unit->name);
        });
    }

    public function import(MasterDataService $masterData): void
    {
        $this->validate(
            ['file' => ['required', 'file', 'extensions:csv,txt', 'max:1024']],
            attributes: ['file' => 'ไฟล์ CSV'],
        );
        $this->showImport = false;

        $this->attempt(function () use ($masterData) {
            $result = $masterData->importOrgUnits((string) $this->file?->get(), Auth::user());
            $this->showSuccess('นำเข้าหอแล้ว', "เพิ่ม {$result['created']} หอ ข้ามรหัสที่มีอยู่แล้ว {$result['skipped']} หอ");
        });
        $this->reset('file');
    }

    public function render(): View
    {
        return view('livewire.admin.org-units', [
            'orgUnits' => OrgUnit::query()->with('defaultCart')->orderBy('code')->paginate($this->perPage),
            'carts' => Cart::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset('orgUnitId', 'code', 'name', 'defaultCartId', 'isActive');
        $this->resetValidation();
    }
}
