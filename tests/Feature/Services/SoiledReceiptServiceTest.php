<?php

use App\Data\ReceiptData;
use App\Enums\LinenType;
use App\Exceptions\BusinessRuleException;
use App\Models\OrgUnit;
use App\Models\ShiftAttendance;
use App\Models\User;
use App\Services\SoiledReceiptService;

test('the linen weight is saved as entered', function () {
    $user = ShiftAttendance::factory()->dirty()->create()->user;

    $receipt = app(SoiledReceiptService::class)->record(
        new ReceiptData(OrgUnit::factory()->create()->id, LinenType::General, 41.7),
        $user,
    );

    expect($receipt->refresh()->net_kg)->toBe(41.7);
    expect($receipt->needs_review)->toBeFalse();
});

test('a weight that is not above zero is refused', function (float $netKg) {
    $unit = OrgUnit::factory()->create();

    expect(fn () => app(SoiledReceiptService::class)->record(
        new ReceiptData($unit->id, LinenType::General, $netKg),
        User::factory()->create(),
    ))->toThrow(BusinessRuleException::class, 'น้ำหนักผ้าต้องมากกว่า 0');
    $this->assertDatabaseEmpty('soiled_receipts');
})->with(['zero' => 0.0, 'negative' => -1.0, 'rounds to zero' => 0.004]);
