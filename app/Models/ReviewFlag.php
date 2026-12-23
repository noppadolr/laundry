<?php

namespace App\Models;

use App\Enums\ReviewReason;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * One reason why a record needs review, and who reviewed it.
 *
 * @property int $id
 * @property string $reviewable_type
 * @property int $reviewable_id
 * @property ReviewReason $reason
 * @property string|null $detail
 * @property bool $is_urgent
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property string|null $review_note
 * @property Carbon $created_at
 * @property-read SoiledReceipt|WashLoad|DryLoad|LinenRequest $reviewable
 * @property-read User|null $reviewer
 */
#[Fillable(['reason', 'detail', 'is_urgent', 'reviewed_by', 'reviewed_at', 'review_note'])]
class ReviewFlag extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'reason' => ReviewReason::class,
            'is_urgent' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function reviewable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
