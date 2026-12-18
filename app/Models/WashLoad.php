<?php

namespace App\Models;

use App\Concerns\HasReviewFlags;
use App\Enums\LinenType;
use App\Enums\WashLoadStatus;
use Database\Factories\WashLoadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $machine_id
 * @property int $wash_program_id
 * @property int|null $rewash_of_id
 * @property LinenType $linen_type
 * @property float $load_kg
 * @property bool $load_is_default
 * @property float $required_temp_c
 * @property int $required_minutes
 * @property float|null $hold_temp_c
 * @property int|null $hold_minutes
 * @property WashLoadStatus $status
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 * @property int $started_by
 * @property int|null $ended_by
 * @property-read Machine $machine
 * @property-read WashProgram $program
 * @property-read WashLoad|null $rewashOf
 * @property-read User $starter
 * @property-read User|null $finisher
 */
#[Fillable([
    'machine_id', 'wash_program_id', 'rewash_of_id', 'linen_type', 'load_kg', 'load_is_default', 'required_temp_c',
    'required_minutes', 'hold_temp_c', 'hold_minutes', 'status', 'started_at', 'ended_at', 'started_by', 'ended_by',
])]
class WashLoad extends Model
{
    /** @use HasFactory<WashLoadFactory> */
    use HasFactory, HasReviewFlags;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'linen_type' => LinenType::class,
            'load_kg' => 'float',
            'load_is_default' => 'boolean',
            'required_temp_c' => 'float',
            'required_minutes' => 'integer',
            'hold_temp_c' => 'float',
            'hold_minutes' => 'integer',
            'status' => WashLoadStatus::class,
            'needs_review' => 'boolean',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    /**
     * Determine whether the measured values reach the criteria copied when the load started.
     */
    public function meetsCriteria(): bool
    {
        return $this->hold_temp_c !== null
            && $this->hold_minutes !== null
            && $this->hold_temp_c >= $this->required_temp_c
            && $this->hold_minutes >= $this->required_minutes;
    }

    /**
     * @return BelongsTo<Machine, $this>
     */
    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    /**
     * @return BelongsTo<WashProgram, $this>
     */
    public function program(): BelongsTo
    {
        return $this->belongsTo(WashProgram::class, 'wash_program_id');
    }

    /**
     * @return BelongsTo<WashLoad, $this>
     */
    public function rewashOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'rewash_of_id');
    }

    /**
     * @return BelongsToMany<DryLoad, $this>
     */
    public function dryLoads(): BelongsToMany
    {
        return $this->belongsToMany(DryLoad::class)->withPivot('is_fully_moved');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function finisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ended_by');
    }
}
