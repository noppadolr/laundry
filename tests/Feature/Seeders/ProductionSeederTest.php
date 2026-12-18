<?php

use App\Enums\MachineStatus;
use App\Enums\SettingKey;
use App\Enums\UserRole;
use App\Models\Machine;
use App\Models\OrgUnit;
use App\Models\Setting;
use App\Models\Shift;
use App\Models\User;
use App\Models\WashProgram;
use Database\Seeders\DemoSeeder;
use Database\Seeders\ProductionSeeder;

test('the hospital reference data is created without people or wards', function () {
    $this->seed(ProductionSeeder::class);

    $capacities = Machine::query()->orderBy('id')->get()
        ->mapWithKeys(fn (Machine $machine) => [$machine->code => [$machine->capacity_lb, $machine->capacity_kg]]);

    expect($capacities->all())->toEqual([
        'W1' => [200, 90], 'W2' => [125, 56], 'W3' => [125, 56], 'W4' => [200, 90], 'W5' => [50, 23],
        'D1' => [100, 45], 'D2' => [100, 45], 'D3' => [200, 90], 'D4' => [200, 90], 'D5' => [200, 90],
    ]);
    expect(Machine::query()->where('capacity_verified', false)->pluck('code')->all())->toBe(['D1', 'D2']);

    $inactive = Machine::query()->where('code', 'D5')->sole();
    expect($inactive->status)->toBe(MachineStatus::Inactive);
    expect($inactive->status_reason)->toBe('ยังไม่ได้เปิดใช้งาน');

    expect(WashProgram::query()->whereNotNull('approved_at')->exists())->toBeFalse();
    expect(WashProgram::query()->where('min_temp_c', 71)->where('min_hold_minutes', 25)->count())->toBe(2);
    expect(Shift::query()->count())->toBe(3);
    expect(User::query()->count())->toBe(0);
    expect(OrgUnit::query()->count())->toBe(0);
});

test('running the seeder again neither duplicates nor overwrites edited values', function () {
    $this->seed(ProductionSeeder::class);
    Machine::query()->where('code', 'W1')->sole()->update(['name' => 'เครื่องใหญ่', 'capacity_kg' => 88]);
    Setting::query()->where('key', SettingKey::Beds)->sole()->update(['value' => 300]);

    $this->seed(ProductionSeeder::class);

    $this->assertDatabaseCount('machines', 10);
    $this->assertDatabaseCount('wash_programs', 2);
    $this->assertDatabaseCount('shifts', 3);
    $this->assertDatabaseCount('settings', count(SettingKey::cases()));
    $this->assertDatabaseHas('machines', ['code' => 'W1', 'name' => 'เครื่องใหญ่', 'capacity_kg' => 88]);
    $this->assertDatabaseHas('settings', ['key' => 'beds', 'value' => 300]);
});

test('the demo data covers every role and can be run twice', function () {
    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(User::query()->pluck('role')->all())->toEqualCanonicalizing(UserRole::cases());
});

test('the demo data refuses to run in production', function () {
    $this->app->detectEnvironment(fn () => 'production');

    expect(fn () => (new DemoSeeder)->setContainer($this->app)->run())->toThrow(RuntimeException::class);
    $this->assertDatabaseEmpty('users');
});
