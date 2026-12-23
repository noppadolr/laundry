<?php

use App\Enums\DisposalReason;
use App\Enums\SettingKey;
use App\Enums\StockMovementType;
use App\Exceptions\BusinessRuleException;
use App\Models\DryLoad;
use App\Models\LinenRequest;
use App\Models\OrgUnit;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\CorrectionService;
use App\Services\DryLoadService;
use App\Services\SettingService;
use App\Services\StockService;

beforeEach(function () {
    $this->supervisor = User::factory()->supervisor()->create();
    $this->stock = app(StockService::class);
});

test('a finished dry load enters the stock and a cancelled one does not', function () {
    app(DryLoadService::class)->finish(DryLoad::factory()->create(), 38.5, $this->supervisor);
    app(DryLoadService::class)->cancel(DryLoad::factory()->create(), 'เครื่องเสีย', $this->supervisor);

    expect($this->stock->balance())->toBe(38.5);
    expect(StockMovement::sole()->type)->toBe(StockMovementType::Dried);
});

test('correcting a dry weight moves the stock by the difference', function () {
    $load = app(DryLoadService::class)->finish(DryLoad::factory()->create(), 40, $this->supervisor);

    app(CorrectionService::class)->correctDryLoad($load, 30, 'อ่านตาชั่งผิด', $this->supervisor);
    app(CorrectionService::class)->correctDryLoad($load, 32, 'อ่านตาชั่งผิด', $this->supervisor);

    expect($this->stock->balance())->toBe(32.0);
});

test('correcting a dry weight that a count already covers leaves the stock unchanged', function () {
    $load = app(DryLoadService::class)->finish(DryLoad::factory()->create(), 40, $this->supervisor);
    $this->stock->count(35, 'นับจริง', $this->supervisor);

    app(CorrectionService::class)->correctDryLoad($load, 30, 'อ่านตาชั่งผิด', $this->supervisor);

    expect($this->stock->balance())->toBe(35.0);
});

test('correcting a dry load from before the stock existed leaves the stock unchanged', function () {
    app(CorrectionService::class)->correctDryLoad(DryLoad::factory()->finished(40)->create(), 30, 'อ่านตาชั่งผิด', $this->supervisor);

    expect($this->stock->balance())->toBe(0.0);
});

test('purchases and disposals change the balance', function () {
    $this->stock->purchase(100, 15000, null, $this->supervisor);
    $disposal = $this->stock->dispose(12.25, DisposalReason::Torn, null, $this->supervisor);

    expect($disposal)->kg->toBe(-12.25)->balance_kg->toBe(87.75);
    expect($this->stock->balance())->toBe(87.75);
});

test('a weight that is not above zero is refused', function (float $kg) {
    expect(fn () => $this->stock->purchase($kg, null, null, $this->supervisor))->toThrow(BusinessRuleException::class);
    expect(fn () => $this->stock->dispose($kg, DisposalReason::Torn, null, $this->supervisor))->toThrow(BusinessRuleException::class);
    $this->assertDatabaseEmpty('stock_movements');
})->with(['zero' => 0.0, 'negative' => -5.0, 'rounds to zero' => 0.004]);

test('a disposal for another reason needs a note', function () {
    expect(fn () => $this->stock->dispose(5, DisposalReason::Other, ' ', $this->supervisor))->toThrow(BusinessRuleException::class);
});

test('a count sets the balance and needs a reason only when it differs', function () {
    $this->stock->purchase(50, null, null, $this->supervisor);

    expect($this->stock->count(50, null, $this->supervisor)->kg)->toBe(0.0);
    expect(fn () => $this->stock->count(45, null, $this->supervisor))->toThrow(BusinessRuleException::class, '-5.00');
    expect($this->stock->count(45, 'ผ้าหาย', $this->supervisor)->kg)->toBe(-5.0);
    expect($this->stock->balance())->toBe(45.0);
});

test('a stock movement can be neither changed nor deleted', function () {
    $movement = StockMovement::factory()->create();

    expect(fn () => $movement->update(['kg' => 1]))->toThrow(LogicException::class);
    expect(fn () => $movement->delete())->toThrow(LogicException::class);
});

test('the value is unknown until a cost is set, and disposals use the cost of their day', function () {
    $this->stock->purchase(100, null, null, $this->supervisor);
    $this->stock->dispose(10, DisposalReason::Stained, null, $this->supervisor);
    $range = [today()->startOfDay(), today()->endOfDay()];

    expect($this->stock->value())->toBeNull();
    expect($this->stock->summary(...$range)->disposalCost)->toBeNull();

    app(SettingService::class)->set(SettingKey::LinenCostPerKg, 150, today()->toDateString(), $this->supervisor);
    $stock = app(StockService::class);
    expect($stock->value())->toBe(13500.0);
    expect($stock->summary(...$range)->disposalCost)->toBe(1500.0);

    $this->travelTo(today()->addDays(3));
    app(SettingService::class)->set(SettingKey::LinenCostPerKg, 200, today()->toDateString(), $this->supervisor);
    expect(app(StockService::class)->summary(...$range)->disposalCost)->toBe(1500.0);
});

test('the summary compares the daily average of a ward with its par', function () {
    $unit = OrgUnit::factory()->create(['par_kg' => 40]);
    LinenRequest::factory()->for($unit)->issued(60)->create();
    LinenRequest::factory()->for($unit)->issued(40)->create(['issued_at' => now()->subDay()]);
    LinenRequest::factory()->for($unit)->issued(99)->create(['issued_at' => now()->subDays(5)]);

    $row = $this->stock->summary(today()->subDay(), today()->endOfDay())->orgUnits[0];

    expect($row)->toMatchArray(['issued' => 100.0, 'dailyAverage' => 50.0, 'ofPar' => 1.25]);
});
