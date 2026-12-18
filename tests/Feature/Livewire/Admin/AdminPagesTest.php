<?php

use App\Enums\SettingKey;
use App\Enums\UserRole;
use App\Livewire\Admin\Carts;
use App\Livewire\Admin\Labels;
use App\Livewire\Admin\Machines;
use App\Livewire\Admin\OrgUnits;
use App\Livewire\Admin\Programs;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Shifts;
use App\Livewire\Admin\Users;
use App\Models\Cart;
use App\Models\Machine;
use App\Models\OrgUnit;
use App\Models\Shift;
use App\Models\User;
use App\Models\WashProgram;
use Database\Seeders\ProductionSeeder;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

test('no other role can use an admin component directly', function (string $component) {
    foreach ([UserRole::Staff, UserRole::Supervisor, UserRole::InfectionControl, UserRole::Executive] as $role) {
        Livewire::actingAs(User::factory()->role($role)->create())->test($component)->assertForbidden();
    }
})->with([Users::class, Machines::class, OrgUnits::class, Carts::class, Shifts::class, Programs::class, Settings::class, Labels::class]);

test('the admin creates a user who must change the temporary password', function () {
    Livewire::actingAs(User::factory()->admin()->create())->test(Users::class)
        ->call('add')
        ->set('name', 'สมหญิง')
        ->set('username', 'Somying')
        ->set('role', 'staff')
        ->set('password', 'temporary-1')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('password', '');

    $user = User::query()->where('username', 'somying')->sole();
    expect($user->must_change_password)->toBeTrue();
});

test('the last admin cannot be deactivated or demoted from the page', function () {
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Users::class)
        ->call('confirmActivation', $admin->id)->call('toggleActivation')->assertSee('ต้องมีผู้ดูแลระบบที่ใช้งานได้')
        ->call('edit', $admin->id)->set('role', 'staff')->call('save')->assertSee('ต้องมีผู้ดูแลระบบที่ใช้งานได้');

    expect($admin->refresh())->is_active->toBeTrue()->role->toBe(UserRole::Admin);
});

test('a user is deactivated and given a new temporary password', function () {
    $user = User::factory()->create();
    $page = Livewire::actingAs(User::factory()->admin()->create())->test(Users::class);

    $page->call('confirmPasswordReset', $user->id)->set('password', 'temporary-2')->call('resetUserPassword')->assertHasNoErrors();
    expect($user->refresh()->must_change_password)->toBeTrue();

    $page->call('confirmActivation', $user->id)->call('toggleActivation');
    expect($user->refresh()->is_active)->toBeFalse();
});

test('wards are imported from UTF-8 and Thai Excel files and existing codes stay unchanged', function (string $encoding) {
    OrgUnit::factory()->create(['code' => 'W01', 'name' => 'ชื่อเดิม']);
    $csv = "code,name\r\nW01,ชื่อใหม่\r\nW02,หอผู้ป่วยชาย\r\n";
    $contents = $encoding === 'UTF-8' ? "\xEF\xBB\xBF".$csv : iconv('UTF-8', $encoding, $csv);

    Livewire::actingAs(User::factory()->admin()->create())->test(OrgUnits::class)
        ->set('file', UploadedFile::fake()->createWithContent('wards.csv', $contents))
        ->call('import')
        ->assertHasNoErrors()
        ->assertSee('เพิ่ม 1 หอ');

    $this->assertDatabaseHas('org_units', ['code' => 'W01', 'name' => 'ชื่อเดิม']);
    $this->assertDatabaseHas('org_units', ['code' => 'W02', 'name' => 'หอผู้ป่วยชาย']);
})->with(['UTF-8', 'CP874']);

test('a file with an invalid row imports nothing and names the row', function (string $csv, string $message) {
    Livewire::actingAs(User::factory()->admin()->create())->test(OrgUnits::class)
        ->set('file', UploadedFile::fake()->createWithContent('wards.csv', $csv))
        ->call('import')
        ->assertSee($message);

    $this->assertDatabaseEmpty('org_units');
})->with([
    'missing name' => ["code,name\nW01,หอ 1\nW02,\n", 'บรรทัดที่ 3'],
    'duplicate code' => ["code,name\nW01,หอ 1\nW01,หอ 2\n", 'ซ้ำในไฟล์'],
    'wrong header' => ["รหัส,ชื่อ\nW01,หอ 1\n", 'code,name'],
]);

test('machines, carts and shifts can be added and edited', function () {
    $this->seed(ProductionSeeder::class);
    $admin = User::factory()->admin()->create();

    Livewire::actingAs($admin)->test(Machines::class)
        ->call('edit', Machine::query()->where('code', 'D1')->sole()->id)
        ->set('capacityVerified', true)->set('assetNo', '6530-001')
        ->call('save')->assertHasNoErrors();
    $this->assertDatabaseHas('machines', ['code' => 'D1', 'capacity_verified' => true, 'asset_no' => '6530-001', 'type' => 'dryer']);

    Livewire::actingAs($admin)->test(Machines::class)
        ->call('add')->assertSet('defaultLoadPct', '80')
        ->set('code', 'W6')->set('name', 'เครื่องซัก W6')->set('type', 'washer')->set('capacityLb', '50')->set('capacityKg', '23')
        ->call('save')->assertHasNoErrors();
    $this->assertDatabaseHas('machines', ['code' => 'W6', 'status' => 'active']);

    Livewire::actingAs($admin)->test(Carts::class)
        ->call('add')->set('name', 'รถ 1')->set('tareKg', '18.5')->call('save')->assertHasNoErrors();
    expect(Cart::sole()->tare_kg)->toBe(18.5);

    $shift = Shift::query()->where('name', 'เวรเช้า')->sole();
    Livewire::actingAs($admin)->test(Shifts::class)
        ->call('edit', $shift->id)->set('endTime', '13:30')->call('save')->assertHasNoErrors();
    expect($shift->refresh()->timeRange())->toBe('05.00-13.30 น.');
});

test('the admin edits a program, which then waits for approval', function () {
    $program = WashProgram::factory()->approved()->create();

    Livewire::actingAs(User::factory()->admin()->create())->test(Programs::class)
        ->call('edit', $program->id)
        ->set('minTempC', '75')
        ->call('save')
        ->assertSee('ใช้งานได้เมื่อพยาบาล IC อนุมัติ');

    expect($program->refresh()->isApproved())->toBeFalse();
});

test('a setting is added from its start date', function () {
    $this->seed(ProductionSeeder::class);

    Livewire::actingAs(User::factory()->admin()->create())->test(Settings::class)
        ->call('edit', SettingKey::DryMinutesAlert->value)
        ->assertSet('value', '64')
        ->set('value', '60')
        ->call('save')
        ->assertHasNoErrors();

    $this->assertDatabaseHas('settings', ['key' => 'dry_minutes_alert', 'value' => 60]);
    $this->assertDatabaseHas('settings', ['key' => 'dry_minutes_alert', 'value' => 64]);
});

test('the label page warns about a local address and replaces a lost label', function () {
    config(['app.url' => 'http://localhost:8000']);
    $machine = Machine::factory()->create();
    $oldToken = $machine->qr_token;

    Livewire::actingAs(User::factory()->admin()->create())->test(Labels::class)
        ->assertSee($machine->name)
        ->assertSeeHtml('<svg')
        ->assertSee('ยังไม่ควรพิมพ์ใช้จริง')
        ->call('confirmRegenerate', 'machine', $machine->id)
        ->call('regenerate');

    expect($machine->refresh()->qr_token)->not->toBe($oldToken);
    $this->assertDatabaseHas('audit_logs', ['action' => 'qr.regenerated', 'auditable_id' => $machine->id]);
});
