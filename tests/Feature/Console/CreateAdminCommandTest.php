<?php

use App\Enums\UserRole;
use App\Models\User;

test('the command creates an admin from the typed password', function () {
    $this->artisan('laundry:create-admin')
        ->expectsQuestion('ชื่อ-สกุล', 'ผู้ดูแล')
        ->expectsQuestion('ชื่อผู้ใช้', 'itadmin')
        ->expectsQuestion('รหัสผ่านชั่วคราว', 'a-long-password')
        ->expectsQuestion('ยืนยันรหัสผ่าน', 'a-long-password')
        ->assertSuccessful();

    $admin = User::sole();

    expect($admin->role)->toBe(UserRole::Admin);
    expect($admin->must_change_password)->toBeTrue();
});

test('the command refuses a password confirmation that does not match', function () {
    $this->artisan('laundry:create-admin')
        ->expectsQuestion('ชื่อ-สกุล', 'ผู้ดูแล')
        ->expectsQuestion('ชื่อผู้ใช้', 'itadmin')
        ->expectsQuestion('รหัสผ่านชั่วคราว', 'a-long-password')
        ->expectsQuestion('ยืนยันรหัสผ่าน', 'different')
        ->assertFailed();

    $this->assertDatabaseEmpty('users');
});
