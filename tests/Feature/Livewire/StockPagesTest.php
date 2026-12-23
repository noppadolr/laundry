<?php

use App\Enums\UserRole;
use App\Livewire\Admin\Users;
use App\Livewire\Reviews;
use App\Livewire\Stock\IssueLinen;
use App\Livewire\Stock\Overview;
use App\Livewire\Stock\WardRequests;
use App\Models\LinenRequest;
use App\Models\OrgUnit;
use App\Models\User;
use App\Services\StockService;
use Livewire\Livewire;

test('a ward requests linen and sees only its own requests', function () {
    LinenRequest::factory()->create(['note' => 'ของหออื่น']);
    $ward = User::factory()->ward()->create();

    Livewire::actingAs($ward)->test(WardRequests::class)
        ->assertDontSee('ของหออื่น')
        ->call('save')->assertHasErrors('kg')
        ->set('kg', '25')->set('note', 'ผ้าปูเพิ่ม')->call('save')
        ->assertHasNoErrors()
        ->assertSee('ส่งใบขอแล้ว')
        ->assertSee('ผ้าปูเพิ่ม');

    expect(LinenRequest::query()->where('org_unit_id', $ward->org_unit_id)->sole()->requested_kg)->toBe(25.0);
});

test('a ward cannot act on the request of another ward', function (string $action) {
    $request = LinenRequest::factory()->issued()->create();

    Livewire::actingAs(User::factory()->ward()->create())->test(WardRequests::class)->call($action, $request->id)->assertNotFound();
})->with(['confirmReceipt', 'confirmCancel']);

test('staff issue a request with a weight that is not filled in for them', function () {
    $unit = OrgUnit::factory()->create(['par_kg' => 10]);
    $request = LinenRequest::factory()->for($unit)->create();

    Livewire::actingAs(User::factory()->create())->test(IssueLinen::class)
        ->assertSee('ขอเกิน par')
        ->call('open', $request->id)
        ->assertSet('kg', '')
        ->call('issue')->assertHasErrors('kg')
        ->set('kg', '18')->call('issue')
        ->assertHasNoErrors()
        ->assertSee('จ่ายผ้าแล้ว');

    expect($request->refresh()->issued_kg)->toBe(18.0);

    Livewire::actingAs(User::factory()->supervisor()->create())->test(Reviews::class)
        ->assertSee("จ่ายผ้า {$unit->name} 18 กก.")
        ->assertDontSeeHtml("type: 'linen_request'");
});

test('the supervisor records a purchase, a disposal, a count and a par level', function () {
    $unit = OrgUnit::factory()->create();

    Livewire::actingAs(User::factory()->supervisor()->create())->test(Overview::class)
        ->call('openPurchase')->set('kg', '100')->set('totalCost', '15000')->call('purchase')->assertHasNoErrors()
        ->call('openDisposal')->set('kg', '10')->set('disposalReason', 'other')->call('dispose')->assertHasErrors('note')
        ->set('disposalReason', 'torn')->call('dispose')->assertHasNoErrors()
        ->call('openCount')->set('kg', '85')->call('count')->assertHasErrors('note')->assertSet('showCount', true)
        ->set('note', 'นับจริง')->call('count')->assertHasNoErrors()->assertSet('showCount', false)
        ->call('editPar', $unit->id)->set('parKg', '40')->call('savePar')->assertHasNoErrors()
        ->assertSee('ขาด/ชำรุด');

    expect(app(StockService::class)->balance())->toBe(85.0);
    expect($unit->refresh()->par_kg)->toBe(40.0);
});

test('stock actions are refused for roles without the ability', function (UserRole $role, array $actions) {
    foreach ($actions as $action) {
        Livewire::actingAs(User::factory()->role($role)->create())->test(Overview::class)->call($action)->assertForbidden();
    }
})->with([
    'executive' => [UserRole::Executive, ['openPurchase', 'purchase', 'openDisposal', 'dispose', 'openCount', 'count', 'savePar']],
    'staff' => [UserRole::Staff, ['openCount', 'count', 'savePar']],
]);

test('a ward account needs a ward, and other roles never keep one', function () {
    $unit = OrgUnit::factory()->create();
    $page = Livewire::actingAs(User::factory()->admin()->create())->test(Users::class)
        ->call('add')
        ->set('name', 'หอชาย')->set('username', 'ward1')->set('role', 'ward')->set('password', 'temporary-1')
        ->call('save')->assertHasErrors('orgUnitId')
        ->set('orgUnitId', (string) $unit->id)->call('save')->assertHasNoErrors();

    $user = User::query()->where('username', 'ward1')->sole();
    expect($user->org_unit_id)->toBe($unit->id);

    $page->call('edit', $user->id)->set('role', 'staff')->call('save')->assertHasNoErrors();
    expect($user->refresh()->org_unit_id)->toBeNull();
});
