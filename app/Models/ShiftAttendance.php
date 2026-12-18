<?php

namespace App\Models;

use App\Enums\Zone;
use Database\Factories\ShiftAttendanceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property Carbon $work_date
 * @property int $shift_id
 * @property Zone $zone
 * @property float $regular_hours
 * @property float $ot_hours
 * @property-read User $user
 * @property-read Shift $shift
 */
#[Fillable(['user_id', 'work_date', 'shift_id', 'zone', 'regular_hours', 'ot_hours'])]
class ShiftAttendance extends Model
{
    /** @use HasFactory<ShiftAttendanceFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'work_date' => 'date:Y-m-d',
            'zone' => Zone::class,
            'regular_hours' => 'float',
            'ot_hours' => 'float',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Shift, $this>
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }
}
