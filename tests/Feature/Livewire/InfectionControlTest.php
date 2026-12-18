<?php

use App\Enums\UserRole;
use App\Livewire\InfectionControl;
use App\Models\Machine;
use App\Models\User;
use App\Models\WashLoad;
use App\Models\WashProgram;
use Livewire\Livewire;

test('the nurse approves a program and can withdraw the approval with a reason', function () {
    $program = WashProgram::factory()->create();
    $nurse = User::factory()->infectionControl()->create();

    $page = Livewire::actingAs($nurse)->test(InfectionControl::class)
        ->call('confirmApprove', $program->id)
        ->call('approve')
        ->assertSee('อนุมัติโปรแกรมแล้ว');
    expect($program->refresh()->approved_by)->toBe($nurse->id);

    $page->call('confirmRevoke', $program->id)->call('revoke')->assertHasErrors('reason')
        ->set('reason', 'รอสอบเทียบ')->call('revoke')->assertHasNoErrors();
    expect($program->refresh()->isApproved())->toBeFalse();
});

test('criteria edited while the approval is open are not approved', function () {
    $program = WashProgram::factory()->create();
    $page = Livewire::actingAs(User::factory()->infectionControl()->create())->test(InfectionControl::class)
        ->call('confirmApprove', $program->id);
    $program->update(['min_temp_c' => 60]);

    $page->call('approve')->assertSee('เพิ่งถูกแก้ไข');

    expect($program->refresh()->isApproved())->toBeFalse();
});

test('failed loads are listed', function () {
    WashLoad::factory()->hold()->for(Machine::factory(['code' => 'W-FAIL']))->create();

    Livewire::actingAs(User::factory()->infectionControl()->create())->test(InfectionControl::class)->assertSee('W-FAIL');
});

test('no other role can approve a program by calling the component directly', function (UserRole $role) {
    Livewire::actingAs(User::factory()->role($role)->create())->test(InfectionControl::class)->assertForbidden();
})->with([UserRole::Staff, UserRole::Supervisor, UserRole::Executive, UserRole::Admin]);
