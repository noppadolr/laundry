<?php

namespace App\Models;

use App\Concerns\HasReviewFlags;
use App\Enums\LinenType;
use Database\Factories\SoiledReceiptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $org_unit_id
 * @property int $cart_id
 * @property LinenType $linen_type
 * @property float $gross_kg
 * @property float $tare_kg
 * @property float $net_kg
 * @property Carbon $received_at
 * @property int $recorded_by
 * @property-read OrgUnit $orgUnit
 * @property-read Cart $cart
 * @property-read User $recorder
 */
#[Fillable(['org_unit_id', 'cart_id', 'linen_type', 'gross_kg', 'tare_kg', 'net_kg', 'received_at', 'recorded_by'])]
class SoiledReceipt extends Model
{
    /** @use HasFactory<SoiledReceiptFactory> */
    use HasFactory, HasReviewFlags;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'linen_type' => LinenType::class,
            'gross_kg' => 'float',
            'tare_kg' => 'float',
            'net_kg' => 'float',
            'received_at' => 'datetime',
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
     * @return BelongsTo<Cart, $this>
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
