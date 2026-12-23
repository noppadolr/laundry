<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * The balance of the clean linen store. The table has exactly one row, which the migration creates.
 *
 * @property int $id
 * @property float $balance_kg
 */
#[Fillable(['balance_kg'])]
class LinenStock extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['balance_kg' => 'float'];
    }
}
