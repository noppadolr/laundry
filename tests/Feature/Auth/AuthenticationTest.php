<?php

use App\Models\User;
use App\Services\UserService;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate with their username', function () {
    $user = User::factory()->executive()->create(['username' => 'somchai']);

    $response = $this->post(route('login.store'), [
        'username' => 'Somchai',
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrors('username');

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});

test('each role lands on its own page after login', function (string $state, string $route) {
    $user = User::factory()->{$state}()->create();

    $this->post(route('login.store'), ['username' => $user->username, 'password' => 'password'])
        ->assertRedirect(route($route));
})->with([
    'staff' => ['staff', 'machines.board'],
    'supervisor' => ['supervisor', 'machines.board'],
    'ic' => ['infectionControl', 'infection-control'],
    'executive' => ['executive', 'dashboard'],
    'admin' => ['admin', 'admin.users'],
]);

test('an intended page that is not a QR page is ignored after login', function () {
    $this->get(route('admin.users'))->assertRedirect(route('login'));

    $user = User::factory()->staff()->create();

    $this->post(route('login.store'), ['username' => $user->username, 'password' => 'password'])
        ->assertRedirect(route('machines.board'));
});

test('a deactivated account cannot log in', function () {
    $user = User::factory()->inactive()->create();

    $this->post(route('login.store'), ['username' => $user->username, 'password' => 'password'])
        ->assertSessionHasErrors(['username' => 'บัญชีนี้ถูกปิดใช้งาน กรุณาติดต่อผู้ดูแลระบบ']);

    $this->assertGuest();
});

test('an account deactivated while signed in loses its session on the next request', function () {
    $user = User::factory()->create();
    $this->actingAs($user)->get(route('machines.board'))->assertOk();

    $user->update(['is_active' => false]);

    $this->get(route('machines.board'))->assertRedirect(route('login'));
    $this->assertGuest();
});

test('registration, e-mail reset and passkey login are not available', function (string $uri) {
    $this->get($uri)->assertNotFound();
})->with(['/register', '/forgot-password', '/passkeys/login/options']);

test('staying signed in is chosen in advance on phones only', function (string $userAgent, bool $isChosen) {
    $html = $this->withHeader('User-Agent', $userAgent)->get(route('login'))->assertOk()->getContent();

    expect((bool) preg_match('/<ui-checkbox[^>]*\schecked[\s>=]/', $html))->toBe($isChosen);
})->with([
    'iPhone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 Version/18.0 Mobile/15E148 Safari/604.1', true],
    'Android phone' => ['Mozilla/5.0 (Linux; Android 15) AppleWebKit/537.36 Chrome/140.0 Mobile Safari/537.36', true],
    'Android tablet' => ['Mozilla/5.0 (Linux; Android 15) AppleWebKit/537.36 Chrome/140.0 Safari/537.36', false],
    'computer' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/140.0 Safari/537.36', false],
]);

test('a phone stays signed in after its session ends, until the password is reset', function () {
    $user = User::factory()->create();
    $cookieName = auth()->guard('web')->getRecallerName();
    $cookie = $this->post(route('login.store'), ['username' => $user->username, 'password' => 'password', 'remember' => 'on'])
        ->getCookie($cookieName)
        ->getValue();
    $startNewSession = function () {
        $this->flushSession();
        auth()->forgetGuards();
    };

    $startNewSession();
    $this->withCookie($cookieName, $cookie)->get(route('machines.board'))->assertOk();

    app(UserService::class)->resetPassword($user, 'temporary-password', User::factory()->admin()->create());

    $startNewSession();
    $this->withCookie($cookieName, $cookie)->get(route('machines.board'))->assertRedirect(route('login'));
});
