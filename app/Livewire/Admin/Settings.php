<?php

namespace App\Livewire\Admin;

use App\Enums\Ability;
use App\Enums\SettingKey;
use App\Livewire\Concerns\HasPerPage;
use App\Livewire\Concerns\ShowsResult;
use App\Models\Setting;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('ค่าตั้ง')]
class Settings extends Component
{
    use HasPerPage, ShowsResult;

    public string $key = '';

    public string $value = '';

    public string $effectiveFrom = '';

    public bool $showForm = false;

    public function boot(): void
    {
        $this->authorize(Ability::ManageSystem->value);
    }

    public function edit(string $key, SettingService $settings): void
    {
        $this->resetValidation();
        $this->key = SettingKey::from($key)->value;
        $this->effectiveFrom = today()->toDateString();
        $this->value = (string) $settings->valueOn(SettingKey::from($key), $this->effectiveFrom);
        $this->showForm = true;
    }

    public function save(SettingService $settings): void
    {
        $this->validate([
            'key' => ['required', Rule::enum(SettingKey::class)],
            'value' => ['required', 'numeric', $this->key === SettingKey::LinenCostPerKg->value ? 'min:0' : 'gt:0', $this->key === SettingKey::DefaultLoadPct->value ? 'max:100' : 'max:100000'],
            'effectiveFrom' => ['required', 'date_format:Y-m-d'],
        ], attributes: ['value' => 'ค่า', 'effectiveFrom' => 'วันที่เริ่มใช้']);
        $this->showForm = false;

        $this->attempt(function () use ($settings) {
            $settings->set(SettingKey::from($this->key), (float) $this->value, $this->effectiveFrom, Auth::user());
            $this->showSuccess('บันทึกค่าตั้งแล้ว', 'รายงานก่อนวันที่เริ่มใช้ยังใช้ค่าเดิม');
        });
    }

    public function render(SettingService $settings): View
    {
        return view('livewire.admin.settings', [
            'current' => collect(SettingKey::cases())->map(fn (SettingKey $key) => [
                'key' => $key,
                'value' => $settings->valueOn($key, today()->toDateString()),
            ]),
            'history' => Setting::query()->orderByDesc('effective_from')->orderBy('key')->paginate($this->perPage),
        ]);
    }
}
