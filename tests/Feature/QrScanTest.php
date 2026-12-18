<?php

use App\Livewire\Auth\ChangePassword;
use App\Models\Machine;
use App\Models\OrgUnit;
use App\Models\User;
use App\Services\QrCodeService;
use Livewire\Livewire;

test('a guest who scans a label returns to it after logging in', function () {
    $user = User::factory()->create();
    $url = route('scan.machine', Machine::factory()->create()->qr_token);

    $this->get($url)->assertRedirect(route('login'));
    $this->post(route('login.store'), ['username' => $user->username, 'password' => 'password'])->assertRedirect($url);
    $this->get($url)->assertOk();
});

test('the scanned page survives the forced password change', function () {
    $user = User::factory()->mustChangePassword()->create();
    $url = route('scan.org-unit', OrgUnit::factory()->create()->qr_token);

    $this->get($url);
    $this->post(route('login.store'), ['username' => $user->username, 'password' => 'password'])->assertRedirect($url);
    $this->get($url)->assertRedirect(route('password.change'));

    Livewire::test(ChangePassword::class)
        ->set('password', 'my-new-password')
        ->set('password_confirmation', 'my-new-password')
        ->call('save')
        ->assertRedirect($url);
});

test('a role that cannot record work sees the status or a clear refusal', function (string $role, bool $seesMachine) {
    $machine = Machine::factory()->create();
    $unit = OrgUnit::factory()->create();
    $this->actingAs(User::factory()->{$role}()->create());

    $response = $this->get(route('scan.machine', $machine->qr_token));
    $seesMachine
        ? $response->assertOk()->assertSee('ดูสถานะได้อย่างเดียว')
        : $response->assertForbidden()->assertSee('ไม่มีสิทธิ์ใช้งานหน้านี้');

    $this->get(route('scan.org-unit', $unit->qr_token))->assertForbidden()->assertSee('ไม่มีสิทธิ์ใช้งานหน้านี้');
})->with([
    'ic' => ['infectionControl', true],
    'admin' => ['admin', true],
    'executive' => ['executive', false],
]);

test('a replaced label stops working', function () {
    $machine = Machine::factory()->create();
    $oldUrl = route('scan.machine', $machine->qr_token);

    app(QrCodeService::class)->regenerate($machine, User::factory()->admin()->create());

    $this->actingAs(User::factory()->create());
    $this->get($oldUrl)->assertNotFound();
    $this->get(route('scan.machine', $machine->refresh()->qr_token))->assertOk();
});

test('labels use APP_URL and warn about addresses that phones cannot open', function (string $appUrl, bool $isLocal) {
    config(['app.url' => $appUrl]);
    $machine = Machine::factory()->create();
    $qr = app(QrCodeService::class);

    expect($qr->url($machine))->toBe("{$appUrl}/scan/machines/{$machine->qr_token}");
    expect($qr->svg($machine))->toStartWith('<svg');
    expect($qr->hasLocalUrl())->toBe($isLocal);
})->with([
    'localhost' => ['http://localhost:8000', true],
    'Herd domain' => ['https://laundry.test', true],
    'hospital domain' => ['https://laundry.hospital.go.th', false],
]);
