<?php

use App\Models\DryLoad;
use App\Models\Machine;
use App\Models\ShiftAttendance;
use App\Models\SoiledReceipt;
use App\Models\WashLoad;
use App\Services\DashboardService;

beforeEach(function () {
    $this->travelTo('2026-06-10 15:00:00');
});

test('the figures follow the agreed formulas', function () {
    SoiledReceipt::factory()->create(['net_kg' => 200]);
    $washer = Machine::factory()->create(['code' => 'W1', 'capacity_kg' => 100]);
    $original = WashLoad::factory()->hold()->for($washer)->create(['load_kg' => 80, 'status' => 'rewashed', 'load_is_default' => true]);
    WashLoad::factory()->dried()->for($washer)->create(['load_kg' => 80, 'rewash_of_id' => $original->id]);
    WashLoad::factory()->passed()->for($washer)->create(['load_kg' => 40]);
    WashLoad::factory()->passed()->for($washer)->create(['load_kg' => 40]);
    WashLoad::factory()->create(['load_kg' => 500]);
    WashLoad::factory()->create(['load_kg' => 500, 'status' => 'cancelled', 'ended_at' => now()]);
    DryLoad::factory()->finished(150)->create(['started_at' => now()->subMinutes(70)]);
    ShiftAttendance::factory()->create(['regular_hours' => 7, 'ot_hours' => 3]);

    $report = app(DashboardService::class)->report('2026-06-10', '2026-06-10');
    $total = $report->total;

    expect($total->soiledKg)->toBe(200.0);
    expect($total->dryRatio())->toBe(0.75);
    expect($total->productivity())->toBe(15.0);
    expect(round($total->productivityTarget(), 1))->toBe(21.4);
    expect($total->finishedWashes)->toBe(4);
    expect($total->passRate())->toBe(0.75);
    expect(round($total->rewashRate(), 4))->toBe(0.3333);
    expect($total->defaultWeightRate())->toBe(0.25);
    expect($total->averageWashMinutes())->toBe(60.0);
    expect($total->averageDryMinutes())->toBe(70.0);
    expect($total->isDryingTooLong())->toBeTrue();
    expect(collect($report->machines)->firstWhere('code', 'W1'))
        ->toMatchArray(['loads' => 4, 'average_kg' => 60.0, 'capacity_pct' => 0.6]);
});

test('linen of one wash dried in two dryers is not counted twice', function () {
    $washLoads = WashLoad::factory()->dried()->count(2)->create();
    DryLoad::factory()->finished(30)->hasAttached($washLoads, ['is_fully_moved' => false])->create();
    DryLoad::factory()->finished(20)->hasAttached($washLoads, ['is_fully_moved' => true])->create();

    $report = app(DashboardService::class)->report('2026-06-10', '2026-06-10');

    expect($report->total->dryKg)->toBe(50.0);
    expect($report->total->finishedWashes)->toBe(2);
});

test('figures without a denominator are empty instead of zero', function () {
    $total = app(DashboardService::class)->report('2026-06-10', '2026-06-10')->total;

    expect([
        $total->dryRatio(), $total->productivity(), $total->passRate(), $total->rewashRate(),
        $total->averageWashMinutes(), $total->averageDryMinutes(), $total->defaultWeightRate(),
    ])->each->toBeNull();
});

test('days with linen but without attendance are reported', function () {
    SoiledReceipt::factory()->create(['received_at' => '2026-06-08 09:00:00']);
    SoiledReceipt::factory()->create(['received_at' => '2026-06-09 09:00:00']);
    ShiftAttendance::factory()->create(['work_date' => '2026-06-09']);

    expect(app(DashboardService::class)->report('2026-06-07', '2026-06-10')->daysWithoutAttendance)->toBe(['2026-06-08']);
});

test('a dried load that was corrected to failing no longer counts as passed', function () {
    WashLoad::factory()->dried()->create(['hold_temp_c' => 65]);

    expect(app(DashboardService::class)->report('2026-06-10', '2026-06-10')->total->passRate())->toBe(0.0);
});
