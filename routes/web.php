<?php

use App\Enums\Ability;
use App\Http\Controllers\HomeController;
use App\Livewire\Auth\ChangePassword;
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

    $pages = [
        ['machines', 'machines.board', Ability::ViewBoard],
        ['attendance', 'attendance', Ability::ManageAttendance],
        ['reviews', 'reviews', Ability::ReviewRecords],
        ['history', 'history', Ability::ViewHistory],
        ['infection-control', 'infection-control', Ability::ApprovePrograms],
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
