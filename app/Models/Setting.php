<?php

namespace App\Models;

use App\Enums\SettingKey;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property SettingKey $key
 * @property float $value
 * @property Carbon $effective_from
 */
#[Fillable(['key', 'value', 'effective_from'])]
class Setting extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['key' => SettingKey::class, 'value' => 'float', 'effective_from' => 'date:Y-m-d'];
    }
}
