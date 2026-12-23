<?php

namespace App\Services;

use App\Enums\ReviewReason;
use App\Exceptions\BusinessRuleException;
use App\Models\DryLoad;
use App\Models\LinenRequest;
use App\Models\ReviewFlag;
use App\Models\SoiledReceipt;
use App\Models\User;
use App\Models\WashLoad;
use Illuminate\Support\Facades\DB;

class ReviewService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Mark a record for review. A reason that is already open is not added twice.
     */
    public function flag(SoiledReceipt|WashLoad|DryLoad|LinenRequest $record, ReviewReason $reason, ?string $detail = null): void
    {
        $record->openReviewFlags()->firstOrCreate(
            ['reason' => $reason],
            ['detail' => $detail, 'is_urgent' => $reason->isUrgent()],
        );

        $record->forceFill(['needs_review' => true])->save();
    }

    /**
     * Close one reason. The record stays marked until every reason is closed.
     */
    public function resolve(ReviewFlag $flag, User $reviewer, ?string $note = null): void
    {
        DB::transaction(function () use ($flag, $reviewer, $note) {
            $flag = ReviewFlag::query()->lockForUpdate()->findOrFail($flag->id);

            if ($flag->reviewed_at !== null) {
                throw new BusinessRuleException('รายการนี้ถูกตรวจไปแล้ว');
            }

            $flag->update(['reviewed_by' => $reviewer->id, 'reviewed_at' => now(), 'review_note' => $note]);

            $record = $flag->reviewable;
            $record->forceFill(['needs_review' => $record->openReviewFlags()->exists()])->save();

            $this->audit->record(
                $reviewer,
                $record,
                'review.resolved',
                newValues: ['reason' => $flag->reason->value],
                reason: $note,
            );
        });
    }
}
