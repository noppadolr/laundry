<?php

namespace App\Models;

use App\Concerns\HasQrToken;
use Database\Factories\OrgUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property int|null $default_cart_id
 * @property bool $is_active
 * @property-read Cart|null $defaultCart
 */
#[Fillable(['code', 'name', 'default_cart_id', 'is_active'])]
class OrgUnit extends Model
{
    /** @use HasFactory<OrgUnitFactory> */
    use HasFactory, HasQrToken;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    /**
     * @return BelongsTo<Cart, $this>
     */
    public function defaultCart(): BelongsTo
    {
        return $this->belongsTo(Cart::class, 'default_cart_id');
    }
}
