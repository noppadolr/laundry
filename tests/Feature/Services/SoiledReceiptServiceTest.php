<?php

use App\Data\ReceiptData;
use App\Enums\LinenType;
use App\Exceptions\BusinessRuleException;
use App\Models\Cart;
use App\Models\OrgUnit;
use App\Models\ShiftAttendance;
use App\Models\User;
use App\Services\SoiledReceiptService;

test('the net weight is the gross weight without the cart', function () {
    $user = ShiftAttendance::factory()->dirty()->create()->user;
    $cart = Cart::factory()->create(['tare_kg' => 18.5]);

    $receipt = app(SoiledReceiptService::class)->record(
        new ReceiptData(OrgUnit::factory()->create()->id, $cart->id, LinenType::General, 60.2),
        $user,
    );

    expect($receipt->refresh()->net_kg)->toBe(41.7);
    expect($receipt->needs_review)->toBeFalse();
});

test('a gross weight that does not exceed the cart is refused', function (float $grossKg) {
    $unit = OrgUnit::factory()->create();

    expect(fn () => app(SoiledReceiptService::class)->record(
        new ReceiptData($unit->id, $unit->default_cart_id, LinenType::General, $grossKg),
        User::factory()->create(),
    ))->toThrow(BusinessRuleException::class, 'ต้องมากกว่าน้ำหนักรถ');
    $this->assertDatabaseEmpty('soiled_receipts');
})->with(['equal to the cart' => 20.0, 'below the cart' => 19.9]);
