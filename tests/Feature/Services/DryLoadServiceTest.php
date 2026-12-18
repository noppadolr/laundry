<?php

use App\Data\StartDryData;
use App\Enums\WashLoadStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\DryLoad;
use App\Models\Machine;
use App\Models\User;
use App\Models\WashLoad;
use App\Services\DryLoadService;

test('only passed loads can be dried', function (string $state) {
    $load = WashLoad::factory()->{$state}()->create();
    $dryer = Machine::factory()->dryer()->create();

    expect(fn () => app(DryLoadService::class)->start(
        new StartDryData($dryer->id, [$load->id => true]),
        User::factory()->create(),
    ))->toThrow(BusinessRuleException::class, 'อบได้เฉพาะรอบซักที่ผ่าน');
    $this->assertDatabaseEmpty('dry_loads');
})->with(['hold', 'dried']);

test('one load can be split over two dryers and stays available until it is moved out completely', function () {
    $load = WashLoad::factory()->passed()->create();
    [$first, $second] = Machine::factory()->dryer()->count(2)->create();
    $service = app(DryLoadService::class);
    $user = User::factory()->create();

    $service->start(new StartDryData($first->id, [$load->id => false]), $user);
    expect($load->refresh()->status)->toBe(WashLoadStatus::Passed);

    $service->start(new StartDryData($second->id, [$load->id => true]), $user);
    expect($load->refresh()->status)->toBe(WashLoadStatus::Dried);
    expect($load->dryLoads()->count())->toBe(2);
});

test('several loads can share one dryer', function () {
    $loads = WashLoad::factory()->passed()->count(2)->create();

    $dryLoad = app(DryLoadService::class)->start(
        new StartDryData(Machine::factory()->dryer()->create()->id, $loads->mapWithKeys(fn ($load) => [$load->id => true])->all()),
        User::factory()->create(),
    );

    expect($dryLoad->washLoads()->count())->toBe(2);
});

test('a running dryer cannot start again and a finished load cannot be finished twice', function () {
    $dryLoad = DryLoad::factory()->create();
    $washLoad = WashLoad::factory()->passed()->create();
    $service = app(DryLoadService::class);
    $user = User::factory()->create();

    expect(fn () => $service->start(new StartDryData($dryLoad->machine_id, [$washLoad->id => true]), $user))
        ->toThrow(BusinessRuleException::class, 'กำลังอบอยู่');

    $service->finish($dryLoad, 40, $user);

    expect(fn () => $service->finish($dryLoad, 50, $user))->toThrow(BusinessRuleException::class, 'จบไปแล้ว');
    expect($dryLoad->refresh()->dry_kg)->toBe(40.0);
});

test('cancelling a dry load makes the wash load available again', function () {
    $load = WashLoad::factory()->passed()->create();
    $service = app(DryLoadService::class);
    $supervisor = User::factory()->supervisor()->create();
    $dryLoad = $service->start(new StartDryData(Machine::factory()->dryer()->create()->id, [$load->id => true]), $supervisor);

    $service->cancel($dryLoad, 'เลือกผิดเครื่อง', $supervisor);

    expect($load->refresh()->status)->toBe(WashLoadStatus::Passed);
    $this->assertDatabaseHas('audit_logs', ['action' => 'dry.cancelled', 'reason' => 'เลือกผิดเครื่อง']);
});
