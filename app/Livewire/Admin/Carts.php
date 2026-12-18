<?php

namespace App\Livewire\Admin;

use App\Enums\Ability;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\ShowsResult;
use App\Models\Cart;
use App\Services\MasterDataService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('รถ')]
class Carts extends Component
{
    use HasPerPage, ShowsResult;

    #[Locked]
    public ?int $cartId = null;

    public string $name = '';

    public string $tareKg = '';

    public bool $isActive = true;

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

    public function edit(int $cartId): void
    {
        $this->resetForm();
        $cart = Cart::query()->findOrFail($cartId);
        $this->cartId = $cart->id;
        $this->name = $cart->name;
        $this->tareKg = (string) $cart->tare_kg;
        $this->isActive = $cart->is_active;
        $this->showForm = true;
    }

    public function save(MasterDataService $masterData): void
    {
        $this->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('carts', 'name')->ignore($this->cartId)],
            'tareKg' => ['required', 'numeric', 'between:0,500'],
        ], attributes: ['tareKg' => 'น้ำหนักรถเปล่า']);
        $this->showForm = false;

        $this->attempt(function () use ($masterData) {
            $cart = $this->cartId === null ? new Cart : Cart::query()->findOrFail($this->cartId);
            $masterData->save($cart, [
                'name' => $this->name,
                'tare_kg' => (float) $this->tareKg,
                'is_active' => $this->isActive,
            ], Auth::user());
            $this->showSuccess('บันทึกรถแล้ว', $cart->name);
        });
    }

    public function render(): View
    {
        return view('livewire.admin.carts', ['carts' => Cart::query()->orderBy('name')->paginate($this->perPage)]);
    }

    private function resetForm(): void
    {
        $this->reset('cartId', 'name', 'tareKg', 'isActive');
        $this->resetValidation();
    }
}
