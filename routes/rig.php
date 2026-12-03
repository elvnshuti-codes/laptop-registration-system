<?php

use App\Http\Controllers\GateController;
use App\Http\Controllers\RigController;
use Illuminate\Support\Facades\Route;

// The Rig checkpoint: one screen for the Rig Officer (Gate and Entry together).
Route::middleware(['auth', 'force.password.change', 'permission:manage rig checkpoint'])
    ->prefix('rig')->name('rig.')->group(function () {
        Route::get('/', [RigController::class, 'index'])->name('index');
        Route::get('/check-in', [GateController::class, 'create'])->name('create');
        Route::post('/check-in', [GateController::class, 'store'])->name('store');
        Route::get('/visits/{visit}/ticket', [GateController::class, 'ticket'])->name('ticket');
    });