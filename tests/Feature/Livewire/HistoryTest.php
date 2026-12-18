<?php

use App\Enums\UserRole;
use App\Livewire\History;
use App\Models\AuditLog;
use App\Models\DryLoad;
use App\Models\Machine;
use App\Models\SoiledReceipt;
use App\Models\User;
use App\Models\WashLoad;
use App\Services\AuditLogger;
use Livewire\Livewire;

test('the date filter limits the wash history', function () {
    WashLoad::factory()->passed()->for(Machine::factory(['code' => 'W-NEW']))->create();
    WashLoad::factory()->passed()->for(Machine::factory(['code' => 'W-OLD']))->create(['started_at' => now()->subDays(20)]);

    Livewire::actingAs(User::factory()->supervisor()->create())->test(History::class)
        ->assertSee('W-NEW')
        ->assertDontSee('W-OLD')
        ->set('from', today()->subDays(30)->toDateString())
        ->assertSee('W-OLD');
});

test('each tab lists its own records', function () {
    $receipt = SoiledReceipt::factory()->create();
    DryLoad::factory()->finished(43.21)->create();
    $user = User::factory()->supervisor()->create();
    app(AuditLogger::class)->record($user, $receipt, 'receipt.corrected', ['gross_kg' => 1], ['gross_kg' => 2], 'เหตุผลทดสอบ');

    Livewire::actingAs($user)->test(History::class)
        ->set('tab', 'receipts')->assertSee($receipt->orgUnit->name)
        ->set('tab', 'dry')->assertSee('43.21')
        ->set('tab', 'changes')->assertSee('เหตุผลทดสอบ')->assertSee('gross_kg: 2');

    expect(AuditLog::query()->count())->toBe(1);
});

test('the page size can be chosen and other sizes are refused', function () {
    WashLoad::factory()->passed()->count(12)->create();

    Livewire::actingAs(User::factory()->infectionControl()->create())->test(History::class)
        ->set('perPage', 10)
        ->assertViewHas('records', fn ($records) => $records->count() === 10 && $records->total() === 12)
        ->set('perPage', 100000)
        ->assertSet('perPage', 25);
});

test('roles that only view the history get no correction button', function (UserRole $role, bool $canCorrect) {
    WashLoad::factory()->passed()->create();

    $page = Livewire::actingAs(User::factory()->role($role)->create())->test(History::class)->assertOk();

    $canCorrect ? $page->assertSeeHtml('correct-record') : $page->assertDontSeeHtml('correct-record');
})->with([
    'supervisor' => [UserRole::Supervisor, true],
    'ic' => [UserRole::InfectionControl, false],
    'admin' => [UserRole::Admin, false],
]);

test('staff and executives cannot use the history component', function (UserRole $role) {
    Livewire::actingAs(User::factory()->role($role)->create())->test(History::class)->assertForbidden();
})->with([UserRole::Staff, UserRole::Executive]);
