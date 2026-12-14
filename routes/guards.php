<?php

use App\Http\Controllers\GuardController;
use App\Http\Controllers\GuardSetupController;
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

        Route::get('/setup', [GuardSetupController::class, 'index'])->name('setup');
        Route::post('/setup/{kind}', [GuardSetupController::class, 'store'])->name('setup.store');
        Route::put('/setup/{kind}/{id}', [GuardSetupController::class, 'update'])->whereNumber('id')->name('setup.update');
        Route::post('/setup/{kind}/{id}/toggle', [GuardSetupController::class, 'toggle'])->whereNumber('id')->name('setup.toggle');
        Route::delete('/setup/{kind}/{id}', [GuardSetupController::class, 'destroy'])->whereNumber('id')->name('setup.destroy');
    });