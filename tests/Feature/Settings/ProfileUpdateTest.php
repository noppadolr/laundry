<?php

use App\Livewire\Settings\Profile;
use App\Models\AuditLog;
use App\Models\User;
use Livewire\Livewire;

test('profile page is displayed', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/settings/profile')->assertOk();
});

test('the name can be updated and the change is audited', function () {
    $user = User::factory()->create(['name' => 'ชื่อเดิม']);

    Livewire::actingAs($user)->test(Profile::class)
        ->set('name', 'ชื่อใหม่')
        ->call('updateProfileInformation')
        ->assertHasNoErrors();

    $log = AuditLog::sole();

    expect($user->refresh()->name)->toBe('ชื่อใหม่');
    expect($log->old_values)->toBe(['name' => 'ชื่อเดิม']);
    expect($log->new_values)->toBe(['name' => 'ชื่อใหม่']);
});
