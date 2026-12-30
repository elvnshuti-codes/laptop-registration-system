<?php

use App\Http\Controllers\DelegatedEntryController;
use Illuminate\Support\Facades\Route;

// Delegated gadgets at Entry: same permission and checkpoint rules as the staff check-in.
Route::middleware(['auth', 'force.password.change', 'permission:manage staff entry', 'guard.deployed:standard_entry,sample_entry,rig'])
    ->prefix('entry/delegated')->name('entry.delegated.')->group(function () {
        Route::get('/', [DelegatedEntryController::class, 'index'])->name('index');
        Route::get('/{delegation}', [DelegatedEntryController::class, 'show'])->name('show')->whereNumber('delegation');
        Route::post('/{delegation}/id', [DelegatedEntryController::class, 'verifyId'])->name('id')->whereNumber('delegation');
        Route::post('/{delegation}', [DelegatedEntryController::class, 'complete'])->name('complete')->whereNumber('delegation');
    });