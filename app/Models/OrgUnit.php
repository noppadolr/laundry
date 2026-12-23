<?php

namespace App\Models;

use App\Concerns\HasQrToken;
use Database\Factories\OrgUnitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property bool $is_active
 * @property float|null $par_kg The clean linen the ward should have for one day.
 */
#[Fillable(['code', 'name', 'is_active', 'par_kg'])]
class OrgUnit extends Model
{
    /** @use HasFactory<OrgUnitFactory> */
    use HasFactory, HasQrToken;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'par_kg' => 'float'];
    }
}
