<?php

use App\Http\Controllers\DelegationController;
use Illuminate\Support\Facades\Route;

// Public gadget request pages: no sign-in, e-mail code proof. With the feedback pages, the only part meant for the internet.
Route::middleware('throttle:60,1')->prefix('delegate')->name('delegation.')->group(function () {
    Route::get('/', [DelegationController::class, 'start'])->name('start');
    Route::post('/send-code', [DelegationController::class, 'sendCode'])->name('send');
    Route::get('/verify', [DelegationController::class, 'verifyForm'])->name('verify');
    Route::post('/verify', [DelegationController::class, 'verify'])->name('verify.check');
    Route::get('/request', [DelegationController::class, 'requestForm'])->name('request');
    Route::post('/request', [DelegationController::class, 'store'])->name('store');
    Route::post('/cancel/{delegation}', [DelegationController::class, 'cancel'])->whereNumber('delegation')->name('cancel');
    Route::post('/finish', [DelegationController::class, 'finish'])->name('finish');
});