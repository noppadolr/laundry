<?php

use App\Enums\UserRole;
use App\Livewire\Attendance;
use App\Models\Shift;
use App\Models\ShiftAttendance;
use App\Models\User;
use Database\Seeders\ProductionSeeder;
use Livewire\Livewire;

test('the supervisor adds, changes and removes an attendance', function () {
    $this->seed(ProductionSeeder::class);
    $staff = User::factory()->create();

    $page = Livewire::actingAs(User::factory()->supervisor()->create())->test(Attendance::class)
        ->call('add')
        ->assertSet('regularHours', '7')
        ->set('userId', (string) $staff->id)
        ->set('shiftId', (string) Shift::query()->firstOrFail()->id)
        ->set('zone', 'clean')
        ->set('otHours', '2')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee($staff->name);

    $attendance = ShiftAttendance::sole();
    expect($attendance->ot_hours)->toBe(2.0);

    $page->call('edit', $attendance->id)->set('otHours', '3')->call('save')->assertHasNoErrors();
    expect($attendance->refresh()->ot_hours)->toBe(3.0);

    $page->call('confirmDelete', $attendance->id)->call('delete')->assertHasNoErrors();
    $this->assertModelMissing($attendance);
    $this->assertDatabaseHas('audit_logs', ['action' => 'attendance.deleted', 'auditable_id' => $attendance->id]);
});

test('an earlier day asks for a reason', function () {
    $attendance = ShiftAttendance::factory()->create(['work_date' => today()->subDays(3)]);

    Livewire::actingAs(User::factory()->supervisor()->create())
        ->withQueryParams(['date' => today()->subDays(3)->toDateString()])
        ->test(Attendance::class)
        ->call('edit', $attendance->id)
        ->call('save')
        ->assertHasErrors('reason');
});

test('yesterday is copied to the selected day', function () {
    $attendance = ShiftAttendance::factory()->create(['work_date' => today()->subDay()]);

    Livewire::actingAs(User::factory()->supervisor()->create())->test(Attendance::class)
        ->call('copy')
        ->assertSee('เพิ่ม 1 รายการ')
        ->assertSee($attendance->user->name);
});

test('only the supervisor can use the attendance component', function (UserRole $role) {
    Livewire::actingAs(User::factory()->role($role)->create())->test(Attendance::class)->assertForbidden();
})->with([UserRole::Staff, UserRole::InfectionControl, UserRole::Executive, UserRole::Admin]);
