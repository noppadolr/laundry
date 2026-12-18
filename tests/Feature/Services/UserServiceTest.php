<?php

use App\Data\UserData;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\UserService;

test('a new account must change its password and the password is never audited', function () {
    $admin = User::factory()->admin()->create();

    $user = app(UserService::class)->create(new UserData('สมชาย', 'Somchai', UserRole::Staff), 'temporary-1', $admin);

    expect($user->username)->toBe('somchai');
    expect($user->must_change_password)->toBeTrue();
    expect(json_encode(AuditLog::sole()->new_values))->not->toContain('password":"');
});

test('the last admin cannot be deactivated', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->admin()->inactive()->create();

    expect(fn () => app(UserService::class)->deactivate($admin, $admin))->toThrow(BusinessRuleException::class);
    expect($admin->refresh()->is_active)->toBeTrue();
});

test('the last admin cannot be given another role', function () {
    $admin = User::factory()->admin()->create();

    expect(fn () => app(UserService::class)->update($admin, new UserData('A', 'admin', UserRole::Staff), $admin))
        ->toThrow(BusinessRuleException::class);
    expect($admin->refresh()->role)->toBe(UserRole::Admin);
});

test('an admin can be deactivated while another active admin remains', function () {
    [$first, $second] = User::factory()->admin()->count(2)->create();

    app(UserService::class)->deactivate($first, $second);

    expect($first->refresh()->is_active)->toBeFalse();
    $this->assertDatabaseHas('audit_logs', ['action' => 'user.deactivated', 'user_id' => $second->id]);
});

test('audit logs cannot be changed or deleted', function () {
    $user = User::factory()->create();
    app(UserService::class)->changeOwnPassword($user, 'another-password');
    $log = AuditLog::sole();

    expect(fn () => $log->update(['reason' => 'x']))->toThrow(LogicException::class);
    expect(fn () => $log->delete())->toThrow(LogicException::class);
    $this->assertModelExists($log);
});
