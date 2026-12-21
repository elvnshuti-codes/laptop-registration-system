<?php

use App\Http\Controllers\GuardAccessController;
use App\Http\Controllers\GuardAttendanceController;
use App\Http\Controllers\GuardController;
use App\Http\Controllers\GuardDeskController;
use App\Http\Controllers\GuardSetupController;
use App\Http\Controllers\GuardUnitController;
use App\Http\Controllers\KioskController;
use Illuminate\Support\Facades\Route;

// Security guards: the register, the cards and the lists the guard desk chooses from (Admin).
Route::middleware(['auth', 'force.password.change', 'permission:manage guard setup'])
    ->prefix('admin/guards')->name('admin.guards.')->group(function () {
        Route::get('/', [GuardController::class, 'index'])->name('index');
        Route::post('/', [GuardController::class, 'store'])->name('store');
        Route::post('/import', [GuardController::class, 'import'])->name('import');
        Route::get('/cards', [GuardController::class, 'cards'])->name('cards');
        Route::put('/{guard}', [GuardController::class, 'update'])->whereNumber('guard')->name('update');
        Route::post('/{guard}/toggle', [GuardController::class, 'toggle'])->whereNumber('guard')->name('toggle');
        Route::post('/{guard}/login', [GuardController::class, 'createLogin'])->whereNumber('guard')->name('login');
        Route::post('/{guard}/reissue', [GuardController::class, 'reissue'])->whereNumber('guard')->name('reissue');

        Route::get('/units', [GuardUnitController::class, 'index'])->name('units');
        Route::post('/units', [GuardUnitController::class, 'store'])->name('units.store');
        Route::put('/units/{unit}', [GuardUnitController::class, 'update'])->whereNumber('unit')->name('units.update');
        Route::post('/units/{unit}/toggle', [GuardUnitController::class, 'toggle'])->whereNumber('unit')->name('units.toggle');
        Route::post('/units/{unit}/handlers', [GuardUnitController::class, 'handlers'])->whereNumber('unit')->name('units.handlers');

        Route::get('/setup', [GuardSetupController::class, 'index'])->name('setup');
        Route::post('/setup/{kind}', [GuardSetupController::class, 'store'])->name('setup.store');
        Route::put('/setup/{kind}/{id}', [GuardSetupController::class, 'update'])->whereNumber('id')->name('setup.update');
        Route::post('/setup/{kind}/{id}/toggle', [GuardSetupController::class, 'toggle'])->whereNumber('id')->name('setup.toggle');
        Route::delete('/setup/{kind}/{id}', [GuardSetupController::class, 'destroy'])->whereNumber('id')->name('setup.destroy');
    });

// The guard desk: clock officers in and out by scanning their card.
Route::middleware(['auth', 'force.password.change', 'permission:manage guard desk'])
    ->prefix('guard-desk')->name('guarddesk.')->group(function () {
        Route::get('/', [GuardDeskController::class, 'index'])->name('index');
        Route::post('/scan', [GuardDeskController::class, 'scan'])->name('scan');
        Route::get('/in/{guard}', [GuardDeskController::class, 'in'])->whereNumber('guard')->name('in');
        Route::post('/in/{guard}', [GuardDeskController::class, 'clockIn'])->whereNumber('guard')->name('clockin');
        Route::get('/ticket/{duty}', [GuardDeskController::class, 'ticket'])->whereNumber('duty')->name('ticket');
        Route::get('/out/{duty}', [GuardDeskController::class, 'out'])->whereNumber('duty')->name('out');
        Route::post('/out/{duty}', [GuardDeskController::class, 'clockOut'])->whereNumber('duty')->name('clockout');
        Route::get('/done/{duty}', [GuardDeskController::class, 'done'])->whereNumber('duty')->name('done');
    });

// Guard attendance report.
Route::middleware(['auth', 'force.password.change', 'permission:view guard attendance'])
    ->prefix('reports/guard-attendance')->name('guardreports.')->group(function () {
        Route::get('/', [GuardAttendanceController::class, 'index'])->name('attendance');
        Route::get('/csv', [GuardAttendanceController::class, 'csv'])->name('attendance.csv');
    });

// Kiosks: the administrator sets a browser to one checkpoint.
Route::middleware(['auth', 'force.password.change', 'permission:manage guard setup'])
    ->prefix('admin/kiosks')->name('admin.kiosks.')->group(function () {
        Route::get('/', [KioskController::class, 'index'])->name('index');
        Route::post('/', [KioskController::class, 'set'])->name('set');
        Route::post('/clear', [KioskController::class, 'clear'])->name('clear');
    });

// Security guards: why a checkpoint is closed, asking for access, and the decision.
Route::middleware(['auth', 'force.password.change'])
    ->prefix('guard-access')->name('guardaccess.')->group(function () {
        Route::get('/', [GuardAccessController::class, 'status'])->name('status');
        Route::post('/request', [GuardAccessController::class, 'request'])->name('request');

        Route::middleware('permission:approve guard access')->group(function () {
            Route::get('/requests', [GuardAccessController::class, 'requests'])->name('requests');
            Route::post('/requests/{accessRequest}/approve', [GuardAccessController::class, 'approve'])->whereNumber('accessRequest')->name('approve');
            Route::post('/requests/{accessRequest}/decline', [GuardAccessController::class, 'decline'])->whereNumber('accessRequest')->name('decline');
        });
    });