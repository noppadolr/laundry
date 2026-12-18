<?php

use App\Enums\MachineStatus;
use App\Enums\UserRole;
use App\Livewire\MachineBoard;
use App\Models\DryLoad;
use App\Models\Machine;
use App\Models\User;
use App\Models\WashLoad;
use Livewire\Livewire;

test('the board shows what each machine is doing and what waits for drying', function () {
    $this->freezeSecond();
    WashLoad::factory()->for(Machine::factory(['code' => 'W-RUN']))->create(['started_at' => now()->subMinutes(75)]);
    WashLoad::factory()->hold()->for(Machine::factory(['code' => 'W-HOLD']))->create();
    WashLoad::factory()->passed()->for(Machine::factory(['code' => 'W-DONE']))->create(['ended_at' => now()->subMinutes(12)]);
    DryLoad::factory()->for(Machine::factory(['code' => 'D-RUN'])->dryer())->create();
    Machine::factory()->down('สายพานขาด')->create();

    Livewire::actingAs(User::factory()->create())->test(MachineBoard::class)
        ->assertSeeInOrder(['W-DONE', 'W-HOLD', 'ต้องซักซ้ำ', 'W-RUN', 'กำลังซัก', 'ผ่านไป 1 ชม. 15 นาที', 'D-RUN', 'กำลังอบ', 'งานรออบ (1)', 'W-DONE', 'รอมา 12 นาที'])
        ->assertSee('สายพานขาด')
        ->assertSeeHtml('wire:poll');
});

test('only the supervisor and admin can change a machine status by calling the action directly', function (UserRole $role, bool $allowed) {
    $machine = Machine::factory()->create();
    $page = Livewire::actingAs(User::factory()->role($role)->create())->test(MachineBoard::class);

    $page->call('editStatus', $machine->id);

    if (! $allowed) {
        $page->assertForbidden();
        Livewire::actingAs(User::factory()->role($role)->create())->test(MachineBoard::class)->call('saveStatus')->assertForbidden();

        return;
    }

    $page->set('status', 'down')->set('reason', '')->call('saveStatus')->assertHasErrors('reason')
        ->set('reason', 'น้ำรั่ว')->call('saveStatus')->assertHasNoErrors();

    expect($machine->refresh()->status)->toBe(MachineStatus::Down);
    expect($machine->status_reason)->toBe('น้ำรั่ว');
    $this->assertDatabaseHas('audit_logs', ['action' => 'machine.status-changed', 'reason' => 'น้ำรั่ว']);
})->with([
    'staff' => [UserRole::Staff, false],
    'supervisor' => [UserRole::Supervisor, true],
    'ic' => [UserRole::InfectionControl, false],
    'admin' => [UserRole::Admin, true],
]);

test('the executive cannot open the board component', function () {
    Livewire::actingAs(User::factory()->executive()->create())->test(MachineBoard::class)->assertForbidden();
});
