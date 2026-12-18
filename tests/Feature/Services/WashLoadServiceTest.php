<?php

use App\Data\StartWashData;
use App\Data\WashProgramData;
use App\Enums\LinenType;
use App\Enums\ReviewReason;
use App\Enums\WashLoadStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Machine;
use App\Models\ReviewFlag;
use App\Models\ShiftAttendance;
use App\Models\User;
use App\Models\WashLoad;
use App\Models\WashProgram;
use App\Services\WashLoadService;
use App\Services\WashProgramService;

test('a load passes only when both measured values reach the criteria', function (float $temperature, int $minutes, WashLoadStatus $expected) {
    $load = WashLoad::factory()->create();

    app(WashLoadService::class)->finish($load, $temperature, $minutes, User::factory()->create());

    $load->refresh();
    expect($load->status)->toBe($expected);
    expect($load->hold_temp_c)->toBe($temperature);
    expect($load->ended_at)->not->toBeNull();
})->with([
    '70.9 °C for 25 minutes' => [70.9, 25, WashLoadStatus::Hold],
    '71 °C for 24 minutes' => [71.0, 24, WashLoadStatus::Hold],
    '71 °C for 25 minutes' => [71.0, 25, WashLoadStatus::Passed],
]);

test('infectious linen is refused by a program that does not allow it', function () {
    $machine = Machine::factory()->create();
    $program = WashProgram::factory()->approved()->create();

    expect(fn () => app(WashLoadService::class)->start(
        new StartWashData($machine->id, $program->id, LinenType::Infectious, 50),
        User::factory()->create(),
    ))->toThrow(BusinessRuleException::class, 'ใช้กับผ้าติดเชื้อไม่ได้');
    $this->assertDatabaseEmpty('wash_loads');
});

test('a program without approval is refused', function () {
    $machine = Machine::factory()->create();
    $program = WashProgram::factory()->create();

    expect(fn () => app(WashLoadService::class)->start(
        new StartWashData($machine->id, $program->id, LinenType::General, 50),
        User::factory()->create(),
    ))->toThrow(BusinessRuleException::class, 'ยังไม่ได้รับอนุมัติ');
    $this->assertDatabaseEmpty('wash_loads');
});

test('a machine that is already running cannot start another load', function () {
    $running = WashLoad::factory()->create();

    expect(fn () => app(WashLoadService::class)->start(
        new StartWashData($running->machine_id, $running->wash_program_id, LinenType::General, 50),
        User::factory()->create(),
    ))->toThrow(BusinessRuleException::class, 'กำลังซักอยู่');
    $this->assertDatabaseCount('wash_loads', 1);
});

test('a load cannot be finished twice', function () {
    $load = WashLoad::factory()->create();
    $stale = WashLoad::query()->findOrFail($load->id);
    $user = User::factory()->create();
    app(WashLoadService::class)->finish($load, 71, 25, $user);

    expect(fn () => app(WashLoadService::class)->finish($stale, 60, 10, $user))->toThrow(BusinessRuleException::class, 'จบไปแล้ว');
    expect($load->refresh()->hold_temp_c)->toBe(71.0);
});

test('a machine that is down or a dryer cannot start a wash', function (Machine $machine) {
    $program = WashProgram::factory()->approved()->create();

    expect(fn () => app(WashLoadService::class)->start(
        new StartWashData($machine->id, $program->id, LinenType::General, 50),
        User::factory()->create(),
    ))->toThrow(BusinessRuleException::class);
})->with([
    'down' => fn () => Machine::factory()->down()->create(),
    'dryer' => fn () => Machine::factory()->dryer()->create(),
]);

test('the next load of a machine with a failed load is its rewash with the same linen and weight', function () {
    $failed = WashLoad::factory()->hold()->create(['linen_type' => LinenType::Infectious, 'load_kg' => 61.5]);
    $program = WashProgram::factory()->approved()->infectious()->create();

    $rewash = app(WashLoadService::class)->start(
        new StartWashData($failed->machine_id, $program->id, LinenType::General, 10),
        User::factory()->create(),
    );

    expect($rewash->rewash_of_id)->toBe($failed->id);
    expect($rewash->linen_type)->toBe(LinenType::Infectious);
    expect($rewash->load_kg)->toBe(61.5);
    expect($failed->refresh()->status)->toBe(WashLoadStatus::Rewashed);
});

test('using the default weight is recorded', function (?float $loadKg, float $expectedKg, bool $isDefault) {
    $machine = Machine::factory()->create();
    $program = WashProgram::factory()->approved()->create();

    $load = app(WashLoadService::class)->start(
        new StartWashData($machine->id, $program->id, LinenType::General, $loadKg),
        User::factory()->create(),
    );

    expect($load->load_kg)->toBe($expectedKg);
    expect($load->load_is_default)->toBe($isDefault);
})->with([
    'left empty' => [null, 72.0, true],
    'unchanged default' => [72.0, 72.0, true],
    'weighed' => [65.0, 65.0, false],
]);

test('the criteria are copied when the load starts, so editing the program changes neither old results nor criteria', function () {
    $program = WashProgram::factory()->approved()->create();
    $load = WashLoad::factory()->passed()->for($program, 'program')->create();

    app(WashProgramService::class)->save(
        new WashProgramData($program->name, 80, 30, false),
        User::factory()->admin()->create(),
        $program,
    );

    expect($program->refresh()->isApproved())->toBeFalse();
    expect($load->refresh()->status)->toBe(WashLoadStatus::Passed);
    expect($load->required_temp_c)->toBe(71.0);
});

test('an overweight load is recorded and marked for review', function () {
    $user = ShiftAttendance::factory()->dirty()->create()->user;
    $program = WashProgram::factory()->approved()->create();

    $load = app(WashLoadService::class)->start(
        new StartWashData(Machine::factory()->create()->id, $program->id, LinenType::General, 95),
        $user,
    );

    expect($load->refresh()->needs_review)->toBeTrue();
    expect($load->reviewFlags()->pluck('reason')->all())->toBe([ReviewReason::OverCapacity]);
});

test('a hold time longer than the wash is recorded and marked for review', function () {
    $this->freezeSecond();
    $user = ShiftAttendance::factory()->dirty()->create()->user;
    $load = WashLoad::factory()->create(['started_at' => now()->subMinutes(20)]);

    app(WashLoadService::class)->finish($load, 71, 25, $user);

    expect($load->refresh()->status)->toBe(WashLoadStatus::Passed);
    expect($load->reviewFlags()->pluck('reason')->all())->toBe([ReviewReason::HoldLongerThanWash]);
});

test('work outside the shift or zone is recorded and marked for review', function (User $user, ?ReviewReason $reason) {
    $program = WashProgram::factory()->approved()->create();

    $load = app(WashLoadService::class)->start(
        new StartWashData(Machine::factory()->create()->id, $program->id, LinenType::General, 50),
        $user,
    );

    expect($load->refresh()->needs_review)->toBe($reason !== null);
    expect(ReviewFlag::query()->first()?->reason)->toBe($reason);
})->with([
    'no attendance' => [fn () => User::factory()->create(), ReviewReason::NotOnShift],
    'clean zone' => [fn () => ShiftAttendance::factory()->clean()->create()->user, ReviewReason::WrongZone],
    'only yesterday' => [fn () => ShiftAttendance::factory()->dirty()->create(['work_date' => today()->subDay()])->user, ReviewReason::NotOnShift],
    'dirty zone' => [fn () => ShiftAttendance::factory()->dirty()->create()->user, null],
]);

test('cancelling a load frees the machine and returns a failed original to the queue', function () {
    $failed = WashLoad::factory()->hold()->create();
    $service = app(WashLoadService::class);
    $supervisor = User::factory()->supervisor()->create();
    $rewash = $service->start(new StartWashData($failed->machine_id, $failed->wash_program_id), $supervisor);

    $service->cancel($rewash, 'ไฟดับ', $supervisor);

    expect($rewash->refresh()->status)->toBe(WashLoadStatus::Cancelled);
    expect($failed->refresh()->status)->toBe(WashLoadStatus::Hold);
    $this->assertDatabaseHas('audit_logs', ['action' => 'wash.cancelled', 'reason' => 'ไฟดับ', 'user_id' => $supervisor->id]);
});

test('a failed load moves to another washer only while its own washer cannot be used', function () {
    $failed = WashLoad::factory()->hold()->create();
    $target = Machine::factory()->create();
    $supervisor = User::factory()->supervisor()->create();
    $move = fn () => app(WashLoadService::class)->rewashElsewhere(
        $failed,
        new StartWashData($target->id, $failed->wash_program_id),
        'เครื่องเดิมเสีย',
        $supervisor,
    );

    expect($move)->toThrow(BusinessRuleException::class, 'เครื่องเดิมยังใช้งานได้');

    $failed->machine->update(['status' => 'down', 'status_reason' => 'เสีย']);
    $rewash = $move();

    expect($rewash->machine_id)->toBe($target->id);
    expect($rewash->rewash_of_id)->toBe($failed->id);
    $this->assertDatabaseHas('audit_logs', ['action' => 'wash.rewash-moved', 'reason' => 'เครื่องเดิมเสีย']);
});
