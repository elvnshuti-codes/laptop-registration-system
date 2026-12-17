<?php

use App\Http\Controllers\GateController;
use App\Http\Controllers\ReceptionBookingController;
use App\Http\Controllers\RigController;
use App\Http\Controllers\RigReceptionController;
use Illuminate\Support\Facades\Route;

// The Rig checkpoint: one screen for the Rig Officer (Gate and Entry together).
Route::middleware(['auth', 'force.password.change', 'permission:manage rig checkpoint', 'guard.deployed:rig'])
    ->prefix('rig')->name('rig.')->group(function () {
        Route::get('/', [RigController::class, 'index'])->name('index');
        Route::get('/check-in', [GateController::class, 'create'])->name('create');
        Route::post('/check-in', [GateController::class, 'store'])->name('store');
        Route::get('/booking-lookup', [GateController::class, 'bookingLookup'])->name('booking.lookup');
        Route::get('/visits/{visit}/ticket', [GateController::class, 'ticket'])->name('ticket');

        // Check-out at the Rig gate: the same screens as the Main Gate, for Rig visitors only.
        Route::get('/checkout', [GateController::class, 'checkoutIndex'])->name('checkout.index');
        Route::get('/checkout/lookup', [GateController::class, 'checkoutLookup'])->name('checkout.lookup');
        Route::get('/checkout/{visit}/receipt', [GateController::class, 'receipt'])->name('checkout.receipt');
        Route::get('/{visit}/checkout', [GateController::class, 'checkoutShow'])->name('checkout.show');
        Route::post('/{visit}/checkout', [GateController::class, 'checkout'])->name('checkout');
        Route::get('/{visit}/checkout/done', [GateController::class, 'checkoutDone'])->name('checkout.done');
    });

// Rig reception: serving the visitors who checked in at the Rig gate.
Route::middleware(['auth', 'force.password.change', 'permission:manage rig reception'])
    ->prefix('rig-reception')->name('rigrec.')->group(function () {
        Route::get('/', [RigReceptionController::class, 'index'])->name('index');
        Route::get('/lookup', [RigReceptionController::class, 'lookup'])->name('lookup');
        Route::get('/visits/{visit}', [RigReceptionController::class, 'show'])->name('visits.show');
        Route::post('/visits/{visit}', [RigReceptionController::class, 'store'])->name('visits.store');
        Route::post('/visits/{visit}/intake', [RigReceptionController::class, 'intake'])->name('visits.intake');
        Route::post('/records/{reception}/served', [RigReceptionController::class, 'markServed'])->name('served');
        Route::post('/exceptions/{exception}/acknowledge', [RigReceptionController::class, 'acknowledge'])->name('exceptions.acknowledge');

        // Bookings made for the Rig (the same screens as Standard House, filtered to the Rig).
        Route::get('/bookings', [ReceptionBookingController::class, 'index'])->name('bookings.index');
        Route::get('/bookings/create', [ReceptionBookingController::class, 'create'])->name('bookings.create');
        Route::post('/bookings', [ReceptionBookingController::class, 'store'])->name('bookings.store');
        Route::get('/bookings/{booking}', [ReceptionBookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{booking}/cancel', [ReceptionBookingController::class, 'cancel'])->name('bookings.cancel');
    });