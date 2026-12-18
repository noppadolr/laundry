<?php

namespace App\Concerns;

use App\Models\ReviewFlag;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * @property bool $needs_review
 */
trait HasReviewFlags
{
    /**
     * @return MorphMany<ReviewFlag, $this>
     */
    public function reviewFlags(): MorphMany
    {
        return $this->morphMany(ReviewFlag::class, 'reviewable');
    }

    /**
     * @return MorphMany<ReviewFlag, $this>
     */
    public function openReviewFlags(): MorphMany
    {
        return $this->reviewFlags()->whereNull('reviewed_at');
    }
}
