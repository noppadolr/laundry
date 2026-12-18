<?php

use App\Enums\LinenType;
use App\Enums\UserRole;
use App\Enums\WashLoadStatus;
use App\Livewire\Scan\WashStation;
use App\Models\Machine;
use App\Models\User;
use App\Models\WashLoad;
use App\Models\WashProgram;
use Livewire\Livewire;

test('an idle washer opens with only the allowed defaults', function () {
    $program = WashProgram::factory()->approved()->create();
    $machine = Machine::factory()->create();

    Livewire::actingAs(User::factory()->create())->test(WashStation::class, ['machineId' => $machine->id])
        ->assertSet('loadKg', '72')
        ->assertSet('linenType', '')
        ->assertSet('programId', '')
        ->set('linenType', LinenType::General->value)
        ->assertSet('programId', (string) $program->id);
});

test('the default program matches the linen type and is never one that waits for approval', function () {
    WashProgram::factory()->infectious()->create(['name' => 'ก ยังไม่อนุมัติ']);
    $infectious = WashProgram::factory()->approved()->infectious()->create(['name' => 'ข ติดเชื้อ']);
    $general = WashProgram::factory()->approved()->create(['name' => 'ค ทั่วไป']);

    Livewire::actingAs(User::factory()->create())->test(WashStation::class, ['machineId' => Machine::factory()->create()->id])
        ->set('linenType', LinenType::Infectious->value)
        ->assertSet('programId', (string) $infectious->id)
        ->assertDontSee('ก ยังไม่อนุมัติ')
        ->assertDontSee('ค ทั่วไป')
        ->set('linenType', LinenType::General->value)
        ->assertSet('programId', (string) $general->id);
});

test('a running washer opens with empty measured values and shows the criteria', function () {
    $load = WashLoad::factory()->create();

    Livewire::actingAs(User::factory()->create())->test(WashStation::class, ['machineId' => $load->machine_id])
        ->assertSet('holdTempC', '')
        ->assertSet('holdMinutes', '')
        ->assertSee('เกณฑ์ไม่ต่ำกว่า 71°C')
        ->call('finish')
        ->assertHasErrors(['holdTempC', 'holdMinutes']);

    expect($load->refresh()->status)->toBe(WashLoadStatus::Running);
});

test('staff start and finish a load from the page', function () {
    $program = WashProgram::factory()->approved()->create();
    $machine = Machine::factory()->create();
    $staff = User::factory()->create();

    Livewire::actingAs($staff)->test(WashStation::class, ['machineId' => $machine->id])
        ->set('linenType', LinenType::General->value)
        ->call('confirmStart')
        ->assertSet('showConfirm', true)
        ->call('start')
        ->assertHasNoErrors()
        ->assertRedirectToRoute('machines.board');
    expect(session('result.1'))->toBe('เริ่มซักแล้ว');

    $load = WashLoad::sole();
    expect($load->started_by)->toBe($staff->id);
    expect($load->wash_program_id)->toBe($program->id);
    expect($load->load_is_default)->toBeTrue();

    Livewire::test(WashStation::class, ['machineId' => $machine->id])
        ->set('holdTempC', '70.9')->set('holdMinutes', '25')
        ->call('finish')
        ->assertRedirectToRoute('machines.board');

    expect($load->refresh()->status)->toBe(WashLoadStatus::Hold);

    Livewire::test(WashStation::class, ['machineId' => $machine->id])->assertSee('เริ่มซักซ้ำ');
});

test('the machine board shows the outcome of the finished load once', function (string $temperature, string $title, string $message) {
    $load = WashLoad::factory()->for(Machine::factory()->state(['name' => 'เครื่องซัก 1']))->create();

    Livewire::actingAs(User::factory()->staff()->create())->test(WashStation::class, ['machineId' => $load->machine_id])
        ->set('holdTempC', $temperature)->set('holdMinutes', '25')
        ->call('finish')
        ->assertRedirectToRoute('machines.board');

    $this->get(route('machines.board'))->assertSeeInOrder([$title, "เครื่องซัก 1 {$message}"]);
    $this->get(route('machines.board'))->assertDontSee($message);
})->with([
    'passed' => ['71', 'ผ่านเกณฑ์', 'นำผ้าไปอบได้'],
    'failed' => ['70.9', 'ไม่ผ่านเกณฑ์', 'ห้ามนำผ้าไปอบ'],
]);

test('a refused finish stays on the page and shows why', function () {
    $load = WashLoad::factory()->create();
    $page = Livewire::actingAs(User::factory()->staff()->create())->test(WashStation::class, ['machineId' => $load->machine_id])
        ->set('holdTempC', '71')->set('holdMinutes', '25');
    $load->update(['status' => WashLoadStatus::Cancelled]);

    $page->call('finish')->assertNoRedirect()->assertSet('resultIsSuccess', false)->assertSet('showResult', true);
});

test('a page that was opened before another device started the machine does not act on the new state', function () {
    $program = WashProgram::factory()->approved()->create();
    $machine = Machine::factory()->create();
    $page = Livewire::actingAs(User::factory()->create())->test(WashStation::class, ['machineId' => $machine->id])
        ->set('linenType', LinenType::General->value);
    WashLoad::factory()->hold()->for($machine)->for($program, 'program')->create();

    $page->call('start')->assertSet('resultIsSuccess', false)->assertSee('สถานะเครื่องเปลี่ยนไปแล้ว');

    $this->assertDatabaseCount('wash_loads', 1);
});

test('a machine that is down shows the reason and no start form', function () {
    $machine = Machine::factory()->down('สายพานขาด')->create();

    Livewire::actingAs(User::factory()->create())->test(WashStation::class, ['machineId' => $machine->id])
        ->assertSee('สายพานขาด')
        ->assertDontSeeHtml('wire:submit="confirmStart"');
});

test('only staff and supervisors can record a wash by calling the action directly', function (UserRole $role, bool $canView, bool $canRecord) {
    $load = WashLoad::factory()->create();
    $page = Livewire::actingAs(User::factory()->role($role)->create())->test(WashStation::class, ['machineId' => $load->machine_id]);

    if (! $canView) {
        $page->assertForbidden();

        return;
    }

    $page->assertOk()->set('holdTempC', '71')->set('holdMinutes', '25')->call('finish');

    $canRecord ? $page->assertOk() : $page->assertForbidden();
    expect($load->refresh()->status)->toBe($canRecord ? WashLoadStatus::Passed : WashLoadStatus::Running);
})->with([
    'staff' => [UserRole::Staff, true, true],
    'supervisor' => [UserRole::Supervisor, true, true],
    'ic' => [UserRole::InfectionControl, true, false],
    'executive' => [UserRole::Executive, false, false],
    'admin' => [UserRole::Admin, true, false],
]);

test('only the supervisor can cancel a load', function () {
    $load = WashLoad::factory()->create();

    Livewire::actingAs(User::factory()->staff()->create())->test(WashStation::class, ['machineId' => $load->machine_id])
        ->set('reason', 'กดผิด')->call('cancel')->assertForbidden();
    expect($load->refresh()->status)->toBe(WashLoadStatus::Running);

    Livewire::actingAs(User::factory()->supervisor()->create())->test(WashStation::class, ['machineId' => $load->machine_id])
        ->call('cancel')->assertHasErrors('reason')
        ->set('reason', 'กดผิด')->call('cancel')->assertHasNoErrors();
    expect($load->refresh()->status)->toBe(WashLoadStatus::Cancelled);
});
