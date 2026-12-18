<?php

namespace App\Models;

use App\Concerns\HasReviewFlags;
use Database\Factories\DryLoadFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $machine_id
 * @property float|null $dry_kg
 * @property Carbon $started_at
 * @property Carbon|null $ended_at
 * @property Carbon|null $cancelled_at
 * @property int $started_by
 * @property int|null $ended_by
 * @property-read Machine $machine
 * @property-read User $starter
 * @property-read User|null $finisher
 */
#[Fillable(['machine_id', 'dry_kg', 'started_at', 'ended_at', 'cancelled_at', 'started_by', 'ended_by'])]
class DryLoad extends Model
{
    /** @use HasFactory<DryLoadFactory> */
    use HasFactory, HasReviewFlags;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dry_kg' => 'float',
            'needs_review' => 'boolean',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isRunning(): bool
    {
        return $this->ended_at === null && $this->cancelled_at === null;
    }

    public function statusLabel(): string
    {
        return match (true) {
            $this->cancelled_at !== null => 'ยกเลิก',
            $this->ended_at !== null => 'อบเสร็จ',
            default => 'กำลังอบ',
        };
    }

    /**
     * @return BelongsTo<Machine, $this>
     */
    public function machine(): BelongsTo
    {
        return $this->belongsTo(Machine::class);
    }

    /**
     * @return BelongsToMany<WashLoad, $this>
     */
    public function washLoads(): BelongsToMany
    {
        return $this->belongsToMany(WashLoad::class)->withPivot('is_fully_moved');
    }

    /**
     * Whether a wash load was divided over several dry loads, so that only its highest possible weight is known here.
     */
    public function hasDividedWashLoad(): bool
    {
        return $this->washLoads()
            ->where(fn (Builder $query) => $query
                ->where('dry_load_wash_load.is_fully_moved', false)
                ->orWhereHas('dryLoads', fn (Builder $dryLoads) => $dryLoads->whereNull('cancelled_at')->whereKeyNot($this->id)))
            ->exists();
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
