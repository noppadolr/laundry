<?php

use App\Models\User;

test('the root page shows guests the public summary', function () {
    $this->get(route('home'))->assertOk()->assertViewIs('landing');
});

test('the root page sends users to the landing page of their role', function () {
    $this->actingAs(User::factory()->executive()->create())
        ->get(route('home'))
        ->assertRedirect(route('dashboard'));
});
