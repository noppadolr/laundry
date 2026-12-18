<?php

use App\Enums\ReviewReason;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Models\WashLoad;
use App\Services\ReviewService;

test('a record stays marked until every reason is reviewed', function () {
    $load = WashLoad::factory()->passed()->create();
    $supervisor = User::factory()->supervisor()->create();
    $service = app(ReviewService::class);
    $service->flag($load, ReviewReason::OverCapacity);
    $service->flag($load, ReviewReason::OverCapacity);
    $service->flag($load, ReviewReason::NotOnShift);
    [$first, $second] = $load->reviewFlags()->get();

    $service->resolve($first, $supervisor, 'ชั่งใหม่แล้ว');
    expect($load->refresh()->needs_review)->toBeTrue();

    $service->resolve($second, $supervisor);
    expect($load->refresh()->needs_review)->toBeFalse();
    expect($first->refresh()->reviewed_by)->toBe($supervisor->id);
    expect($first->reviewed_at)->not->toBeNull();
    expect(fn () => $service->resolve($first, $supervisor))->toThrow(BusinessRuleException::class);
});
