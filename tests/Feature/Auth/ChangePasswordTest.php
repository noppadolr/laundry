<?php

use App\Livewire\Auth\ChangePassword;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

test('a user with a temporary password must change it before opening any page', function (string $route) {
    $this->actingAs(User::factory()->supervisor()->mustChangePassword()->create())
        ->get(route($route))
        ->assertRedirect(route('password.change'));
})->with(['machines.board', 'dashboard', 'profile.edit']);

test('the temporary password is replaced and the user continues to the landing page', function () {
    $user = User::factory()->mustChangePassword()->create();

    Livewire::actingAs($user)->test(ChangePassword::class)
        ->set('password', 'my-new-password')
        ->set('password_confirmation', 'my-new-password')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('machines.board'));

    $user->refresh();

    expect($user->must_change_password)->toBeFalse();
    expect(Hash::check('my-new-password', $user->password))->toBeTrue();
});

test('the temporary password cannot be reused', function () {
    $user = User::factory()->mustChangePassword()->create();

    Livewire::actingAs($user)->test(ChangePassword::class)
        ->set('password', 'password')
        ->set('password_confirmation', 'password')
        ->call('save')
        ->assertHasErrors('password');

    expect($user->refresh()->must_change_password)->toBeTrue();
});
