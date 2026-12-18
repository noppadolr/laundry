<?php

namespace App\Models;

use App\Enums\LinenType;
use Database\Factories\WashProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property float $min_temp_c
 * @property int $min_hold_minutes
 * @property bool $allow_infectious
 * @property int|null $approved_by
 * @property Carbon|null $approved_at
 * @property-read User|null $approver
 */
#[Fillable(['name', 'min_temp_c', 'min_hold_minutes', 'allow_infectious'])]
class WashProgram extends Model
{
    /** @use HasFactory<WashProgramFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_temp_c' => 'float',
            'min_hold_minutes' => 'integer',
            'allow_infectious' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    public function accepts(LinenType $linenType): bool
    {
        return $linenType !== LinenType::Infectious || $this->allow_infectious;
    }
}
