<?php

use App\Enums\SettingKey;
use App\Models\User;
use App\Services\SettingService;

test('a report of an earlier day keeps the value of that day', function () {
    $admin = User::factory()->admin()->create();
    $settings = app(SettingService::class);
    $settings->set(SettingKey::TargetKgPerPersonDay, 150, '2026-01-01', $admin);
    $settings->set(SettingKey::TargetKgPerPersonDay, 180, '2026-06-01', $admin);

    expect($settings->valueOn(SettingKey::TargetKgPerPersonDay, '2026-05-31'))->toBe(150.0);
    expect($settings->valueOn(SettingKey::TargetKgPerPersonDay, '2026-06-01'))->toBe(180.0);
});
