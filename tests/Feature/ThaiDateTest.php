<?php

use App\Livewire\Admin\Settings;
use App\Livewire\Attendance;
use App\Livewire\Dashboard;
use App\Livewire\History;
use App\Models\SoiledReceipt;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\ThaiDate;
use Database\Seeders\ProductionSeeder;
use Livewire\Livewire;

test('dates are shown with the Buddhist year', function () {
    expect(ThaiDate::date('2028-02-29'))->toBe('29/02/2571');
    expect(ThaiDate::dateTime(now()->setDateTime(2026, 12, 31, 23, 59)))->toBe('31/12/2569 23:59');
    expect(ThaiDate::date(null))->toBe('-');
});

test('only dates in audit values are converted', function (mixed $value, string $expected) {
    expect(ThaiDate::auditValue($value))->toBe($expected);
})->with([
    'date' => ['2026-06-10', '10/06/2569'],
    'midnight' => ['2026-06-10 00:00:00', '10/06/2569'],
    'date and time' => ['2026-06-10 14:05:00', '10/06/2569 14:05'],
    'UTC time' => ['2026-06-10T07:05:00.000000Z', '10/06/2569 14:05'],
    'number' => [75.5, '75.5'],
    'text' => ['2026', '2026'],
    'list' => [['ก'], '["ก"]'],
]);

test('pages show Buddhist years while the stored and filtered dates stay Gregorian', function () {
    $this->travelTo('2026-06-10 15:00:00');
    $this->seed(ProductionSeeder::class);
    $supervisor = User::factory()->supervisor()->create();
    $receipt = SoiledReceipt::factory()->create();
    app(AuditLogger::class)->record($supervisor, $receipt, 'receipt.corrected', ['received_at' => '2026-06-09 08:00:00'], [], 'x');

    $this->actingAs($supervisor);
    Livewire::test(Dashboard::class)->assertSee('10/06/2569')->assertDontSee('10/06/2026')->assertSet('to', '2026-06-10');
    Livewire::test(History::class)
        ->set('tab', 'receipts')->assertSee('10/06/2569 15:00')
        ->set('tab', 'changes')->assertSee('received_at: 09/06/2569 08:00');
    Livewire::test(Attendance::class)->assertSet('date', '2026-06-10')->assertDontSeeHtml('type="date"');

    $this->actingAs(User::factory()->admin()->create());
    Livewire::test(Settings::class)->assertSee('01/01/2569')->assertDontSeeHtml('type="date"');
});
