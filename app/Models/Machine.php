<?php

namespace App\Models;

use App\Concerns\HasQrToken;
use App\Enums\MachineStatus;
use App\Enums\MachineType;
use App\Enums\WashLoadStatus;
use Database\Factories\MachineFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property MachineType $type
 * @property float $capacity_lb
 * @property float $capacity_kg
 * @property int $default_load_pct
 * @property bool $capacity_verified
 * @property MachineStatus $status
 * @property string|null $status_reason
 * @property string|null $asset_no
 * @property-read WashLoad|null $runningWashLoad
 * @property-read WashLoad|null $heldWashLoad
 * @property-read DryLoad|null $runningDryLoad
 */
#[Fillable(['code', 'name', 'type', 'capacity_lb', 'capacity_kg', 'default_load_pct', 'capacity_verified', 'status', 'status_reason', 'asset_no'])]
class Machine extends Model
{
    /** @use HasFactory<MachineFactory> */
    use HasFactory, HasQrToken;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => MachineType::class,
            'status' => MachineStatus::class,
            'capacity_lb' => 'float',
            'capacity_kg' => 'float',
            'default_load_pct' => 'integer',
            'capacity_verified' => 'boolean',
        ];
    }

    /**
     * @return HasMany<WashLoad, $this>
     */
    public function washLoads(): HasMany
    {
        return $this->hasMany(WashLoad::class);
    }

    /**
     * @return HasMany<DryLoad, $this>
     */
    public function dryLoads(): HasMany
    {
        return $this->hasMany(DryLoad::class);
    }

    /**
     * @return HasOne<WashLoad, $this>
     */
    public function runningWashLoad(): HasOne
    {
        return $this->hasOne(WashLoad::class)->where('status', WashLoadStatus::Running);
    }

    /**
     * The oldest load that failed and still has to be washed again.
     *
     * @return HasOne<WashLoad, $this>
     */
    public function heldWashLoad(): HasOne
    {
        return $this->hasOne(WashLoad::class)->where('status', WashLoadStatus::Hold)->orderBy('id');
    }

    /**
     * @return HasOne<DryLoad, $this>
     */
    public function runningDryLoad(): HasOne
    {
        return $this->hasOne(DryLoad::class)->whereNull('ended_at')->whereNull('cancelled_at');
    }

    public function isActive(): bool
    {
        return $this->status === MachineStatus::Active;
    }

    public function defaultLoadKg(): float
    {
        return round($this->capacity_kg * $this->default_load_pct / 100, 1);
    }
}
