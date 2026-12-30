<?php

use App\Http\Controllers\DelegationAdminController;
use Illuminate\Support\Facades\Route;

// Delegated gadget requests (Administrator).
Route::middleware(['auth', 'force.password.change', 'permission:manage users'])
    ->prefix('admin/delegations')->name('admin.delegations.')->group(function () {
        Route::get('/', [DelegationAdminController::class, 'index'])->name('index');
        Route::post('/{delegation}/cancel', [DelegationAdminController::class, 'cancel'])->name('cancel')->whereNumber('delegation');
        Route::post('/{delegation}/retention', [DelegationAdminController::class, 'extend'])->name('extend')->whereNumber('delegation');
    });