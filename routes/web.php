<?php

use App\Enums\Ability;
use App\Http\Controllers\HomeController;
use App\Livewire\Attendance;
use App\Livewire\Auth\ChangePassword;
use App\Livewire\History;
use App\Livewire\InfectionControl;
use App\Livewire\MachineBoard;
use App\Livewire\Reviews;
use App\Livewire\Scan\ReceiveLinen;
use App\Livewire\Scan\ScanMachine;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::livewire('change-password', ChangePassword::class)->middleware('auth')->name('password.change');

Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::livewire('scan/machines/{machine:qr_token}', ScanMachine::class)
        ->middleware('can:'.Ability::ViewBoard->value)
        ->name('scan.machine');
    Route::livewire('scan/units/{orgUnit:qr_token}', ReceiveLinen::class)
        ->middleware('can:'.Ability::RecordWork->value)
        ->name('scan.org-unit');
    Route::livewire('receipts/create', ReceiveLinen::class)
        ->middleware('can:'.Ability::RecordWork->value)
        ->name('receipts.create');

    Route::livewire('machines', MachineBoard::class)->middleware('can:'.Ability::ViewBoard->value)->name('machines.board');
    Route::livewire('attendance', Attendance::class)->middleware('can:'.Ability::ManageAttendance->value)->name('attendance');
    Route::livewire('reviews', Reviews::class)->middleware('can:'.Ability::ReviewRecords->value)->name('reviews');
    Route::livewire('history', History::class)->middleware('can:'.Ability::ViewHistory->value)->name('history');
    Route::livewire('infection-control', InfectionControl::class)->middleware('can:'.Ability::ApprovePrograms->value)->name('infection-control');

    $pages = [
        ['dashboard', 'dashboard', Ability::ViewDashboard],
        ['admin/users', 'admin.users', Ability::ManageSystem],
        ['admin/machines', 'admin.machines', Ability::ManageSystem],
        ['admin/org-units', 'admin.org-units', Ability::ManageSystem],
        ['admin/carts', 'admin.carts', Ability::ManageSystem],
        ['admin/shifts', 'admin.shifts', Ability::ManageSystem],
        ['admin/programs', 'admin.programs', Ability::ManagePrograms],
        ['admin/settings', 'admin.settings', Ability::ManageSystem],
        ['admin/labels', 'admin.labels', Ability::ManageSystem],
    ];

    foreach ($pages as [$uri, $name, $ability]) {
        Route::view($uri, 'dashboard')->middleware('can:'.$ability->value)->name($name);
    }
});

require __DIR__.'/settings.php';
