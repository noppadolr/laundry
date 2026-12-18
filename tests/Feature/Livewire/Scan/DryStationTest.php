<?php

use App\Enums\UserRole;
use App\Enums\WashLoadStatus;
use App\Livewire\Scan\DryStation;
use App\Models\DryLoad;
use App\Models\Machine;
use App\Models\User;
use App\Models\WashLoad;
use Livewire\Livewire;

test('an idle dryer selects the load that waited the longest and asks whether it was emptied', function () {
    WashLoad::factory()->passed()->create(['ended_at' => now()->subMinutes(5)]);
    $oldest = WashLoad::factory()->passed()->create(['ended_at' => now()->subMinutes(50)]);

    Livewire::actingAs(User::factory()->create())->test(DryStation::class, ['machineId' => Machine::factory()->dryer()->create()->id])
        ->assertSet('washLoadIds', [(string) $oldest->id])
        ->call('start')
        ->assertHasErrors('moved.'.$oldest->id);

    $this->assertDatabaseEmpty('dry_loads');
});

test('a failed load is not offered for drying', function () {
    WashLoad::factory()->hold()->for(Machine::factory(['code' => 'W-HOLD']))->create();

    Livewire::actingAs(User::factory()->create())->test(DryStation::class, ['machineId' => Machine::factory()->dryer()->create()->id])
        ->assertSet('washLoadIds', [])
        ->assertDontSee('W-HOLD');
});

test('staff start a dry load and finish it with the weighed linen', function () {
    $washLoad = WashLoad::factory()->passed()->create();
    $dryer = Machine::factory()->dryer()->create(['name' => 'เครื่องอบ 1']);

    Livewire::actingAs(User::factory()->create())->test(DryStation::class, ['machineId' => $dryer->id])
        ->set('moved.'.$washLoad->id, 'all')
        ->call('start')
        ->assertHasNoErrors()
        ->assertRedirectToRoute('machines.board');

    expect($washLoad->refresh()->status)->toBe(WashLoadStatus::Dried);
    $this->get(route('machines.board'))->assertSeeInOrder(['เริ่มอบแล้ว', 'เครื่องอบ 1 เมื่ออบเสร็จ']);

    Livewire::test(DryStation::class, ['machineId' => $dryer->id])
        ->assertSet('dryKg', '')
        ->call('finish')
        ->assertHasErrors('dryKg')
        ->assertNoRedirect()
        ->set('dryKg', '48.5')
        ->call('finish')
        ->assertHasNoErrors()
        ->assertRedirectToRoute('machines.board');

    expect(DryLoad::sole()->dry_kg)->toBe(48.5);
    $this->get(route('machines.board'))->assertSeeInOrder(['จบรอบอบแล้ว', 'เครื่องอบ 1 ผ้าแห้ง 48.5 กก.']);
});

test('only staff and supervisors can record drying by calling the action directly', function (UserRole $role, bool $canView, bool $canRecord) {
    $dryLoad = DryLoad::factory()->create();
    $page = Livewire::actingAs(User::factory()->role($role)->create())->test(DryStation::class, ['machineId' => $dryLoad->machine_id]);

    if (! $canView) {
        $page->assertForbidden();

        return;
    }

    $page->set('dryKg', '40')->call('finish');

    $canRecord ? $page->assertOk() : $page->assertForbidden();
    expect($dryLoad->refresh()->dry_kg)->toBe($canRecord ? 40.0 : null);
})->with([
    'staff' => [UserRole::Staff, true, true],
    'supervisor' => [UserRole::Supervisor, true, true],
    'ic' => [UserRole::InfectionControl, true, false],
    'executive' => [UserRole::Executive, false, false],
    'admin' => [UserRole::Admin, true, false],
]);

test('a running dryer shows the weight of its linen, or the highest possible weight when a wash load was divided', function () {
    $first = WashLoad::factory()->dried()->create(['load_kg' => 72]);
    $second = WashLoad::factory()->dried()->create(['load_kg' => 40.5]);
    $dryLoad = DryLoad::factory()->create();
    $dryLoad->washLoads()->attach([$first->id => ['is_fully_moved' => true], $second->id => ['is_fully_moved' => true]]);
    $this->actingAs(User::factory()->create());
    $page = fn () => Livewire::test(DryStation::class, ['machineId' => $dryLoad->machine_id]);

    $page()->assertSee('ผ้าทั่วไป 72 กก.')->assertSee('น้ำหนักผ้าที่กำลังอบ 112.5 กก.');

    $cancelled = DryLoad::factory()->create(['cancelled_at' => now()]);
    $cancelled->washLoads()->attach($first->id, ['is_fully_moved' => true]);
    $page()->assertSee('น้ำหนักผ้าที่กำลังอบ 112.5 กก.');

    DryLoad::factory()->finished()->create()->washLoads()->attach($first->id, ['is_fully_moved' => false]);
    $page()->assertSee('น้ำหนักผ้าที่กำลังอบ ไม่เกิน 112.5 กก.');
});

test('linen that stays behind in the washer makes the weight an upper limit', function () {
    $dryLoad = DryLoad::factory()->create();
    $dryLoad->washLoads()->attach(WashLoad::factory()->passed()->create()->id, ['is_fully_moved' => false]);

    Livewire::actingAs(User::factory()->create())->test(DryStation::class, ['machineId' => $dryLoad->machine_id])
        ->assertSee('น้ำหนักผ้าที่กำลังอบ ไม่เกิน 72.0 กก.');
});
