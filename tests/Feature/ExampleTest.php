<?php

use App\Models\User;

test('the root page sends guests to the login page', function () {
    $this->get(route('home'))->assertRedirect(route('login'));
});

test('the root page sends users to the landing page of their role', function () {
    $this->actingAs(User::factory()->executive()->create())
        ->get(route('home'))
        ->assertRedirect(route('dashboard'));
});
