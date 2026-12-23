<?php

namespace App\Models;

use App\Concerns\HasReviewFlags;
use App\Enums\LinenRequestStatus;
use Database\Factories\LinenRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A ward's request for clean linen, and what the laundry issued for it.
 *
 * @property int $id
 * @property int $org_unit_id
 * @property LinenRequestStatus $status
 * @property float $requested_kg
 * @property string|null $note
 * @property Carbon $requested_at
 * @property int $requested_by
 * @property float|null $issued_kg
 * @property Carbon|null $issued_at
 * @property int|null $issued_by
 * @property Carbon|null $received_at
 * @property int|null $received_by
 * @property Carbon|null $cancelled_at
 * @property-read OrgUnit $orgUnit
 * @property-read User $requester
 * @property-read User|null $issuer
 * @property-read User|null $receiver
 */
#[Fillable([
    'org_unit_id', 'status', 'requested_kg', 'note', 'requested_at', 'requested_by', 'issued_kg', 'issued_at', 'issued_by',
    'received_at', 'received_by', 'cancelled_at',
])]
class LinenRequest extends Model
{
    /** @use HasFactory<LinenRequestFactory> */
    use HasFactory, HasReviewFlags;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => LinenRequestStatus::class,
            'requested_kg' => 'float',
            'issued_kg' => 'float',
            'requested_at' => 'datetime',
            'issued_at' => 'datetime',
            'received_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'needs_review' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<OrgUnit, $this>
     */
    public function orgUnit(): BelongsTo
    {
        return $this->belongsTo(OrgUnit::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function receiver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
