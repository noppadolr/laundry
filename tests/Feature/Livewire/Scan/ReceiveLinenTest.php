<?php

use App\Enums\LinenType;
use App\Enums\UserRole;
use App\Livewire\Scan\ReceiveLinen;
use App\Models\OrgUnit;
use App\Models\SoiledReceipt;
use App\Models\User;
use Livewire\Livewire;

test('a scanned ward fills in its cart and leaves the linen type and weight empty', function () {
    $unit = OrgUnit::factory()->create();

    Livewire::actingAs(User::factory()->create())->test(ReceiveLinen::class, ['orgUnit' => $unit])
        ->assertSet('orgUnitId', (string) $unit->id)
        ->assertSet('cartId', (string) $unit->default_cart_id)
        ->assertSet('linenType', '')
        ->assertSet('grossKg', '')
        ->call('confirm')
        ->assertHasErrors(['linenType', 'grossKg']);
});

test('staff record a receipt and the next form starts empty again', function () {
    $unit = OrgUnit::factory()->create();
    $staff = User::factory()->create();

    Livewire::actingAs($staff)->test(ReceiveLinen::class, ['orgUnit' => $unit])
        ->set('linenType', LinenType::Infectious->value)
        ->set('grossKg', '65.5')
        ->call('confirm')
        ->assertSet('showConfirm', true)
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('น้ำหนักผ้าสุทธิ 45.5 กก.')
        ->assertSet('linenType', '')
        ->assertSet('grossKg', '');

    $receipt = SoiledReceipt::sole();
    expect($receipt->net_kg)->toBe(45.5);
    expect($receipt->recorded_by)->toBe($staff->id);
    expect($receipt->needs_review)->toBeTrue();
});

test('the page cannot be used by a role that does not record work', function (UserRole $role) {
    Livewire::actingAs(User::factory()->role($role)->create())
        ->test(ReceiveLinen::class, ['orgUnit' => OrgUnit::factory()->create()])
        ->assertForbidden();
})->with([UserRole::InfectionControl, UserRole::Executive, UserRole::Admin]);

test('a deactivated ward shows no form', function () {
    $unit = OrgUnit::factory()->inactive()->create();

    $this->actingAs(User::factory()->create())->get(route('scan.org-unit', $unit->qr_token))
        ->assertOk()
        ->assertSee('หอนี้ถูกปิดใช้งาน')
        ->assertDontSee('บันทึกรับผ้า');
});
