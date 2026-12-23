<?php

use App\Enums\Ability;
use App\Http\Controllers\ExportDashboardController;
use App\Http\Controllers\HomeController;
use App\Livewire\Admin;
use App\Livewire\Attendance;
use App\Livewire\Auth\ChangePassword;
use App\Livewire\Dashboard;
use App\Livewire\History;
use App\Livewire\InfectionControl;
use App\Livewire\MachineBoard;
use App\Livewire\Reviews;
use App\Livewire\Scan\ReceiveLinen;
use App\Livewire\Scan\ScanMachine;
use App\Livewire\Stock\IssueLinen;
use App\Livewire\Stock\Overview;
use App\Livewire\Stock\WardRequests;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::livewire('change-password', ChangePassword::class)->middleware('auth')->name('password.change');

Route::middleware(['auth', 'password.changed'])->group(function () {
    Route::middleware('can:'.Ability::ViewBoard->value)->group(function () {
        Route::livewire('machines', MachineBoard::class)->name('machines.board');
        Route::livewire('scan/machines/{machine:qr_token}', ScanMachine::class)->name('scan.machine');
    });

    Route::middleware('can:'.Ability::RecordWork->value)->group(function () {
        Route::livewire('receipts/create', ReceiveLinen::class)->name('receipts.create');
        Route::livewire('scan/units/{orgUnit:qr_token}', ReceiveLinen::class)->name('scan.org-unit');
    });

    Route::livewire('linen-requests', WardRequests::class)->middleware('can:'.Ability::RequestLinen->value)->name('linen-requests');
    Route::livewire('stock', Overview::class)->middleware('can:'.Ability::ViewStock->value)->name('stock');
    Route::livewire('stock/issue', IssueLinen::class)->middleware('can:'.Ability::RecordStock->value)->name('stock.issue');

    Route::livewire('attendance', Attendance::class)->middleware('can:'.Ability::ManageAttendance->value)->name('attendance');
    Route::livewire('reviews', Reviews::class)->middleware('can:'.Ability::ReviewRecords->value)->name('reviews');
    Route::livewire('history', History::class)->middleware('can:'.Ability::ViewHistory->value)->name('history');
    Route::livewire('infection-control', InfectionControl::class)->middleware('can:'.Ability::ApprovePrograms->value)->name('infection-control');
    Route::livewire('dashboard', Dashboard::class)->middleware('can:'.Ability::ViewDashboard->value)->name('dashboard');
    Route::get('dashboard/export', ExportDashboardController::class)->middleware('can:'.Ability::ExportDashboard->value)->name('dashboard.export');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::livewire('programs', Admin\Programs::class)->middleware('can:'.Ability::ManagePrograms->value)->name('programs');

        Route::middleware('can:'.Ability::ManageSystem->value)->group(function () {
            Route::livewire('users', Admin\Users::class)->name('users');
            Route::livewire('machines', Admin\Machines::class)->name('machines');
            Route::livewire('org-units', Admin\OrgUnits::class)->name('org-units');
            Route::livewire('shifts', Admin\Shifts::class)->name('shifts');
            Route::livewire('settings', Admin\Settings::class)->name('settings');
            Route::livewire('labels', Admin\Labels::class)->name('labels');
        });
    });
});

require __DIR__.'/settings.php';
