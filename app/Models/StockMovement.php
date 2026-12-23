<?php

namespace App\Models;

use App\Enums\DisposalReason;
use App\Enums\StockMovementType;
use Database\Factories\StockMovementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use LogicException;

/**
 * An append-only change of the linen stock. A mistake is put right by a count, not by editing.
 *
 * @property int $id
 * @property StockMovementType $type
 * @property float $kg Positive when linen comes in and negative when it goes out.
 * @property float $balance_kg The balance after this movement.
 * @property int|null $dry_load_id
 * @property int|null $linen_request_id
 * @property DisposalReason|null $disposal_reason
 * @property float|null $total_cost
 * @property string|null $note
 * @property Carbon $recorded_at
 * @property int $recorded_by
 * @property-read DryLoad|null $dryLoad
 * @property-read LinenRequest|null $linenRequest
 * @property-read User $recorder
 */
#[Fillable(['type', 'kg', 'balance_kg', 'dry_load_id', 'linen_request_id', 'disposal_reason', 'total_cost', 'note', 'recorded_at', 'recorded_by'])]
class StockMovement extends Model
{
    /** @use HasFactory<StockMovementFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Stock movements cannot be updated.'));
        static::deleting(fn () => throw new LogicException('Stock movements cannot be deleted.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => StockMovementType::class,
            'kg' => 'float',
            'balance_kg' => 'float',
            'disposal_reason' => DisposalReason::class,
            'total_cost' => 'float',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<DryLoad, $this>
     */
    public function dryLoad(): BelongsTo
    {
        return $this->belongsTo(DryLoad::class);
    }

    /**
     * @return BelongsTo<LinenRequest, $this>
     */
    public function linenRequest(): BelongsTo
    {
        return $this->belongsTo(LinenRequest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
