<?php

namespace App\Services;

use App\Enums\SettingKey;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SettingService
{
    /**
     * @var array<string, Collection<int, Setting>>
     */
    private array $history = [];

    public function __construct(private AuditLogger $audit) {}

    /**
     * Get the value that was in effect on a date.
     */
    public function valueOn(SettingKey $key, string $date): float
    {
        $this->history[$key->value] ??= Setting::query()->where('key', $key)->orderByDesc('effective_from')->get()->toBase();

        $setting = $this->history[$key->value]
            ->first(fn (Setting $setting) => $setting->effective_from->toDateString() <= $date);

        return $setting->value ?? $key->default();
    }

    /**
     * Set a value from a date on. Earlier dates keep the value they had.
     */
    public function set(SettingKey $key, float $value, string $effectiveFrom, User $actor): Setting
    {
        unset($this->history[$key->value]);

        return DB::transaction(function () use ($key, $value, $effectiveFrom, $actor) {
            $setting = Setting::query()->where('key', $key)->whereDate('effective_from', $effectiveFrom)->lockForUpdate()->first()
                ?? new Setting(['key' => $key, 'effective_from' => $effectiveFrom]);
            $setting->value = $value;
            $this->audit->save($actor, $setting, 'setting.saved');

            return $setting;
        });
    }
}
