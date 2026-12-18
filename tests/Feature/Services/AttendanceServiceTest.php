<?php

use App\Data\AttendanceData;
use App\Enums\Zone;
use App\Exceptions\BusinessRuleException;
use App\Models\ShiftAttendance;
use App\Models\User;
use App\Services\AttendanceService;

test('the previous day is copied without duplicates and without deactivated users', function () {
    $yesterday = today()->subDay();
    $kept = ShiftAttendance::factory()->clean()->create(['work_date' => $yesterday, 'ot_hours' => 2]);
    $present = ShiftAttendance::factory()->create(['work_date' => $yesterday]);
    ShiftAttendance::factory()->create(['work_date' => today(), 'user_id' => $present->user_id]);
    ShiftAttendance::factory()->for(User::factory()->inactive())->create(['work_date' => $yesterday]);

    $copied = app(AttendanceService::class)->copyFromPreviousDay(today()->toDateString(), User::factory()->supervisor()->create());

    expect($copied)->toBe(1);
    $copy = ShiftAttendance::query()->whereDate('work_date', today())->where('user_id', $kept->user_id)->sole();
    expect($copy->zone)->toBe(Zone::Clean);
    expect($copy->ot_hours)->toBe(2.0);
});

test('a person cannot be added twice to the same shift of a day', function () {
    $row = ShiftAttendance::factory()->create();

    expect(fn () => app(AttendanceService::class)->save(
        new AttendanceData($row->user_id, today()->toDateString(), $row->shift_id, Zone::Dirty, 7, 0),
        User::factory()->supervisor()->create(),
    ))->toThrow(BusinessRuleException::class, 'ลงเวรนี้ในวันดังกล่าวแล้ว');
});

test('changing an earlier day needs a reason', function () {
    $row = ShiftAttendance::factory()->create(['work_date' => today()->subDays(2)]);
    $supervisor = User::factory()->supervisor()->create();
    $data = new AttendanceData($row->user_id, $row->work_date->toDateString(), $row->shift_id, Zone::Dirty, 7, 3);
    $service = app(AttendanceService::class);

    expect(fn () => $service->save($data, $supervisor, $row))->toThrow(BusinessRuleException::class, 'ต้องใส่เหตุผล');
    expect(fn () => $service->delete($row, $supervisor))->toThrow(BusinessRuleException::class, 'ต้องใส่เหตุผล');

    $service->save($data, $supervisor, $row, 'ลืมลง OT');
    expect($row->refresh()->ot_hours)->toBe(3.0);
    $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.updated', 'reason' => 'ลืมลง OT']);
});
