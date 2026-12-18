<?php

use App\Enums\ReviewReason;
use App\Enums\UserRole;
use App\Enums\WashLoadStatus;
use App\Livewire\CorrectRecord;
use App\Livewire\InfectionControl;
use App\Livewire\Reviews;
use App\Models\User;
use App\Models\WashLoad;
use App\Services\ReviewService;
use Livewire\Livewire;

test('urgent reasons come first and can be closed with a note', function () {
    $load = WashLoad::factory()->dried()->create();
    $service = app(ReviewService::class);
    $service->flag($load, ReviewReason::NotOnShift);
    $service->flag($load, ReviewReason::FailedAfterDrying);
    $supervisor = User::factory()->supervisor()->create();
    $urgent = $load->reviewFlags()->where('is_urgent', true)->sole();

    Livewire::actingAs($supervisor)->test(Reviews::class)
        ->assertSeeInOrder([ReviewReason::FailedAfterDrying->label(), ReviewReason::NotOnShift->label()])
        ->call('review', $urgent->id)
        ->set('note', 'แจ้งหอแล้ว')
        ->call('resolve')
        ->assertDontSee(ReviewReason::FailedAfterDrying->label());

    expect($urgent->refresh()->reviewed_by)->toBe($supervisor->id);
    expect($urgent->review_note)->toBe('แจ้งหอแล้ว');
});

test('a correction needs a reason and turns a dried load that fails into an urgent item for both roles', function () {
    $load = WashLoad::factory()->dried()->create();
    $supervisor = User::factory()->supervisor()->create();

    Livewire::actingAs($supervisor)->test(CorrectRecord::class)
        ->dispatch('correct-record', type: 'wash_load', id: $load->id)
        ->assertSet('holdTempC', '71')
        ->set('holdTempC', '65')
        ->call('save')
        ->assertHasErrors('reason')
        ->set('reason', 'อ่านค่าจากกราฟ')
        ->call('save')
        ->assertHasNoErrors()
        ->assertDispatched('record-corrected');

    expect($load->refresh()->status)->toBe(WashLoadStatus::Dried);
    $this->assertDatabaseHas('audit_logs', ['action' => 'wash.corrected', 'reason' => 'อ่านค่าจากกราฟ']);

    $label = ReviewReason::FailedAfterDrying->label();
    Livewire::actingAs($supervisor)->test(Reviews::class)->assertSee($label);
    Livewire::actingAs(User::factory()->infectionControl()->create())->test(InfectionControl::class)->assertSee($label);
});

test('only the supervisor can review or correct by calling the components directly', function (UserRole $role) {
    $user = User::factory()->role($role)->create();

    Livewire::actingAs($user)->test(Reviews::class)->assertForbidden();
    Livewire::actingAs($user)->test(CorrectRecord::class)->assertForbidden();
})->with([UserRole::Staff, UserRole::InfectionControl, UserRole::Executive, UserRole::Admin]);
