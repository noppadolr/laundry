<?php

use App\Enums\MachineStatus;
use App\Enums\UserRole;
use App\Livewire\Dashboard;
use App\Models\Machine;
use App\Models\SoiledReceipt;
use App\Models\User;
use Livewire\Livewire;

test('an empty period shows a dash instead of zero and the attendance warning appears only with linen', function () {
    $this->actingAs(User::factory()->executive()->create());

    Livewire::test(Dashboard::class)
        ->assertSeeInOrder(['อัตราแห้งต่อเปื้อน', '-', 'ผลผลิต', '-'])
        ->assertSee('เป้าหมาย 21.4')
        ->assertDontSee('ผลผลิตไม่ครบถ้วน');

    SoiledReceipt::factory()->create();

    Livewire::test(Dashboard::class)->assertSee('ผลผลิตไม่ครบถ้วน');
});

test('the CSV opens in Excel with Thai text and contains the figures of the range', function () {
    SoiledReceipt::factory()->create(['net_kg' => 1234.5]);
    $today = today()->toDateString();

    $response = $this->actingAs(User::factory()->supervisor()->create())
        ->get(route('dashboard.export', ['from' => $today, 'to' => $today]))
        ->assertOk()
        ->assertDownload("laundry-{$today}-{$today}.csv");

    expect($response->streamedContent())
        ->toStartWith("\xEF\xBB\xBF")
        ->toContain('ผ้าเปื้อน (กก.)')
        ->toContain("{$today},1234.50,1234.50,0.00,0.00,0.0%,0.00,-");
});

test('the export refuses a reversed or too long range', function (string $from, string $to) {
    $this->actingAs(User::factory()->supervisor()->create())
        ->getJson(route('dashboard.export', ['from' => $from, 'to' => $to]))
        ->assertUnprocessable();
})->with([
    'reversed' => ['2026-02-01', '2026-01-01'],
    'too long' => ['2020-01-01', '2026-01-01'],
]);

test('only the supervisor and the executive can export', function (UserRole $role, bool $allowed) {
    $response = $this->actingAs(User::factory()->role($role)->create())
        ->get(route('dashboard.export', ['from' => '2026-01-01', 'to' => '2026-01-02']));

    $allowed ? $response->assertOk() : $response->assertForbidden();
})->with([
    'staff' => [UserRole::Staff, false],
    'supervisor' => [UserRole::Supervisor, true],
    'ic' => [UserRole::InfectionControl, false],
    'executive' => [UserRole::Executive, true],
    'admin' => [UserRole::Admin, false],
]);

test('infection control sees the dashboard without the export button', function () {
    Livewire::actingAs(User::factory()->infectionControl()->create())->test(Dashboard::class)->assertOk()->assertDontSee('ส่งออก CSV');
    Livewire::actingAs(User::factory()->supervisor()->create())->test(Dashboard::class)->assertSee('ส่งออก CSV');
});

test('staff and admin cannot use the dashboard component', function (UserRole $role) {
    Livewire::actingAs(User::factory()->role($role)->create())->test(Dashboard::class)->assertForbidden();
})->with([UserRole::Staff, UserRole::Admin]);

test('the dashboard and the landing page count washers and dryers separately', function () {
    Machine::factory()->washer()->count(3)->create();
    Machine::factory()->washer()->create(['status' => MachineStatus::Inactive]);
    Machine::factory()->dryer()->count(2)->create();
    Machine::factory()->dryer()->down()->create();
    $figures = [
        'เครื่องซักผ้าที่พร้อมใช้', '>3 ', 'เสียหรือหยุดใช้ 0 เครื่อง',
        'เครื่องอบผ้าที่พร้อมใช้', '>2 ', 'เสียหรือหยุดใช้ 1 เครื่อง',
    ];

    $this->get(route('home'))->assertSeeInOrder($figures, false);

    Livewire::actingAs(User::factory()->executive()->create())->test(Dashboard::class)->assertSeeHtmlInOrder($figures);
});
