<?php

use App\Enums\LinenType;
use App\Enums\UserRole;
use App\Livewire\Scan\ReceiveLinen;
use App\Models\OrgUnit;
use App\Models\SoiledReceipt;
use App\Models\User;
use Livewire\Livewire;

test('a scanned ward is filled in and leaves the linen type and weight empty', function () {
    $unit = OrgUnit::factory()->create();

    Livewire::actingAs(User::factory()->create())->test(ReceiveLinen::class, ['orgUnit' => $unit])
        ->assertSet('orgUnitId', (string) $unit->id)
        ->assertSet('linenType', '')
        ->assertSet('netKg', '')
        ->call('confirm')
        ->assertHasErrors(['linenType', 'netKg']);
});

test('staff record a receipt and see the outcome on the machine board', function () {
    $unit = OrgUnit::factory()->create(['name' => 'อายุรกรรมชาย']);
    $staff = User::factory()->create();

    Livewire::actingAs($staff)->test(ReceiveLinen::class, ['orgUnit' => $unit])
        ->set('linenType', LinenType::Infectious->value)
        ->set('netKg', '45.5')
        ->call('confirm')
        ->assertSet('showConfirm', true)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirectToRoute('machines.board');

    $this->get(route('machines.board'))->assertSeeInOrder(['บันทึกรับผ้าแล้ว', 'อายุรกรรมชาย น้ำหนักผ้า 45.5 กก.']);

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
        ->assertSee('หอผู้ป่วยนี้ถูกปิดใช้งาน')
        ->assertDontSee('บันทึกรับผ้า');
});

test('staff choose a ward by tapping it and can change it again', function () {
    $unit = OrgUnit::factory()->create(['name' => 'อายุรกรรมชาย']);
    OrgUnit::factory()->inactive()->create(['name' => 'ปิดแล้ว']);

    Livewire::actingAs(User::factory()->create())->test(ReceiveLinen::class)
        ->assertSee('อายุรกรรมชาย')
        ->assertDontSee('ปิดแล้ว')
        ->assertDontSee('บันทึกรับผ้า')
        ->set('orgUnitId', (string) $unit->id)
        ->assertSee('บันทึกรับผ้า')
        ->assertSee('เปลี่ยนหอผู้ป่วย');
});
