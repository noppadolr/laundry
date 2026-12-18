<?php

use App\Enums\LinenType;
use App\Livewire\Dashboard;
use App\Models\OrgUnit;
use App\Models\SoiledReceipt;
use App\Models\User;
use App\Services\DashboardService;
use App\Support\ChartScale;
use Livewire\Livewire;

beforeEach(function () {
    $this->travelTo('2026-06-10 15:00:00');
});

test('wards are ranked by soiled linen with each type kept apart', function () {
    $small = OrgUnit::factory()->create(['code' => 'A', 'name' => 'หอเล็ก']);
    $large = OrgUnit::factory()->inactive()->create(['code' => 'B', 'name' => 'หอใหญ่']);
    OrgUnit::factory()->create(['name' => 'หอไม่มีผ้า']);
    SoiledReceipt::factory()->for($small)->create(['net_kg' => 25]);
    SoiledReceipt::factory()->for($large)->count(2)->create(['net_kg' => 30]);
    SoiledReceipt::factory()->for($large)->create(['net_kg' => 15, 'linen_type' => LinenType::Infectious]);
    SoiledReceipt::factory()->for($small)->create(['net_kg' => 900, 'received_at' => '2026-06-09 23:59:59']);

    expect(app(DashboardService::class)->report('2026-06-10', '2026-06-10')->orgUnits)->toBe([
        ['code' => 'B', 'name' => 'หอใหญ่', 'general' => 60.0, 'infectious' => 15.0, 'total' => 75.0, 'share' => 0.75],
        ['code' => 'A', 'name' => 'หอเล็ก', 'general' => 25.0, 'infectious' => 0.0, 'total' => 25.0, 'share' => 0.25],
    ]);
});

test('a short range has one point per day, includes days without linen and stops today', function () {
    SoiledReceipt::factory()->create(['net_kg' => 40, 'received_at' => '2026-06-08 09:00:00']);
    SoiledReceipt::factory()->create(['net_kg' => 10, 'received_at' => '2026-06-10 09:00:00', 'linen_type' => LinenType::Infectious]);

    $trend = app(DashboardService::class)->report('2026-06-08', '2026-06-12')->trend;

    expect($trend->interval)->toBe('day');
    expect($trend->points)->toEqual([
        ['label' => '8/6', 'period' => '08/06/2569', 'general' => 40, 'infectious' => 0],
        ['label' => '9/6', 'period' => '09/06/2569', 'general' => 0, 'infectious' => 0],
        ['label' => '10/6', 'period' => '10/06/2569', 'general' => 0, 'infectious' => 10],
    ]);
});

test('longer ranges show the average per day, so an incomplete period does not look like a drop', function (string $from, string $interval, array $lastPoint) {
    foreach (['2026-06-08', '2026-06-09', '2026-06-10'] as $date) {
        SoiledReceipt::factory()->create(['net_kg' => 100, 'received_at' => "{$date} 09:00:00"]);
    }

    $trend = app(DashboardService::class)->report($from, '2026-06-10')->trend;

    expect($trend->interval)->toBe($interval);
    expect(array_last($trend->points))->toEqual($lastPoint);
})->with([
    'weeks' => ['2026-04-01', 'week', ['label' => '8/6', 'period' => '08/06/2569 – 10/06/2569', 'general' => 100, 'infectious' => 0]],
    'months' => ['2025-06-11', 'month', ['label' => 'มิ.ย. 69', 'period' => '01/06/2569 – 10/06/2569', 'general' => 30, 'infectious' => 0]],
]);

test('the axis ends at a round number above the highest value', function (float $highest, array $ticks) {
    expect(ChartScale::ticks($highest))->toEqual($ticks);
})->with([
    'no data' => [0, [0, 1]],
    'exact' => [2000, [0, 500, 1000, 1500, 2000]],
    'between' => [2100, [0, 1000, 2000, 3000]],
    'small' => [0.3, [0, 0.1, 0.2, 0.3]],
]);

test('the executive sees both charts and a clear message when there is no linen', function () {
    $this->actingAs(User::factory()->executive()->create());
    Livewire::test(Dashboard::class)->assertSee('แนวโน้มผ้าเปื้อนแยกประเภท')->assertSee('ไม่มีการรับผ้าในช่วงนี้');

    SoiledReceipt::factory()->for(OrgUnit::factory()->state(['name' => 'หอ <b>ทดสอบ</b>']))->create(['net_kg' => 1234.5]);

    Livewire::test(Dashboard::class)
        ->assertDontSee('ไม่มีการรับผ้าในช่วงนี้')
        ->assertSee('หอ <b>ทดสอบ</b>')
        ->assertSee('1,234.5 กก.');
});
