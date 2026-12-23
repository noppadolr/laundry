<?php

use App\Enums\Ability;
use App\Enums\UserRole;
use App\Models\User;
use App\Support\Navigation;

/**
 * The approved permission matrix, written out by hand so a change to the Ability enum is noticed.
 */
dataset('permission matrix', function () {
    $matrix = [
        'record-work' => ['staff', 'supervisor'],
        'view-board' => ['staff', 'supervisor', 'ic', 'admin'],
        'change-machine-status' => ['supervisor', 'admin'],
        'manage-attendance' => ['supervisor'],
        'review-records' => ['supervisor'],
        'view-history' => ['supervisor', 'ic', 'admin'],
        'manage-programs' => ['admin'],
        'approve-programs' => ['ic'],
        'view-dashboard' => ['supervisor', 'ic', 'executive'],
        'export-dashboard' => ['supervisor', 'executive'],
        'manage-system' => ['admin'],
        'request-linen' => ['ward'],
        'view-stock' => ['staff', 'supervisor', 'executive'],
        'record-stock' => ['staff', 'supervisor'],
        'manage-stock' => ['supervisor'],
    ];

    foreach ($matrix as $ability => $roles) {
        foreach (UserRole::cases() as $role) {
            yield "{$role->value} / {$ability}" => [$role, $ability, in_array($role->value, $roles, true)];
        }
    }
});

dataset('pages', [
    'machines.board' => ['machines.board', ['staff', 'supervisor', 'ic', 'admin']],
    'receipts.create' => ['receipts.create', ['staff', 'supervisor']],
    'linen-requests' => ['linen-requests', ['ward']],
    'stock' => ['stock', ['staff', 'supervisor', 'executive']],
    'stock.issue' => ['stock.issue', ['staff', 'supervisor']],
    'attendance' => ['attendance', ['supervisor']],
    'reviews' => ['reviews', ['supervisor']],
    'history' => ['history', ['supervisor', 'ic', 'admin']],
    'infection-control' => ['infection-control', ['ic']],
    'dashboard' => ['dashboard', ['supervisor', 'ic', 'executive']],
    'admin.users' => ['admin.users', ['admin']],
    'admin.machines' => ['admin.machines', ['admin']],
    'admin.org-units' => ['admin.org-units', ['admin']],
    'admin.shifts' => ['admin.shifts', ['admin']],
    'admin.programs' => ['admin.programs', ['admin']],
    'admin.settings' => ['admin.settings', ['admin']],
    'admin.labels' => ['admin.labels', ['admin']],
]);

test('the gate follows the permission matrix', function (UserRole $role, string $ability, bool $allowed) {
    expect(User::factory()->role($role)->create()->can($ability))->toBe($allowed);
})->with('permission matrix');

test('a deactivated account has no abilities', function () {
    $user = User::factory()->supervisor()->inactive()->create();

    foreach (Ability::cases() as $ability) {
        expect($user->can($ability->value))->toBeFalse();
    }
});

test('opening a page directly is allowed only for the roles of the matrix', function (string $route, array $roles) {
    foreach (UserRole::cases() as $role) {
        $response = $this->actingAs(User::factory()->role($role)->create())->get(route($route));

        in_array($role->value, $roles, true) ? $response->assertOk() : $response->assertForbidden();
    }
})->with('pages');

test('guests are sent to the login page', function (string $route) {
    $this->get(route($route))->assertRedirect(route('login'));
})->with('pages');

test('the menu links only to pages the role may open', function (UserRole $role) {
    $user = User::factory()->role($role)->create();

    $response = $this->actingAs($user)->get(route($role->homeRoute()))->assertOk();

    foreach (Navigation::for($user) as $items) {
        foreach ($items as $item) {
            $response->assertSee(route($item['route']));
            $this->get(route($item['route']))->assertOk();
        }
    }
})->with(UserRole::cases());
