<?php

use App\Http\Controllers\EntryVipController;
use App\Http\Controllers\StaffVipController;
use App\Http\Controllers\VipVisitController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'force.password.change'])->group(function () {
    // Staff VIPs: Admin chooses them, the Entry officer checks them in and out with one click.
    Route::middleware('permission:manage staff vips')->prefix('admin/vips')->name('admin.vips.')->group(function () {
        Route::get('/', [StaffVipController::class, 'index'])->name('index');
        Route::post('/{employee}', [StaffVipController::class, 'mark'])->name('mark');
        Route::delete('/{employee}', [StaffVipController::class, 'remove'])->name('remove');
        Route::get('/{employee}/pass', [StaffVipController::class, 'pass'])->name('pass');
    });

    Route::middleware('permission:manage staff entry')->prefix('entry/vips')->name('entry.vips.')->group(function () {
        Route::get('/', [EntryVipController::class, 'index'])->name('index');
        Route::post('/{employee}/check-in', [EntryVipController::class, 'checkIn'])->name('check-in');
        Route::post('/{employee}/check-out', [EntryVipController::class, 'checkOut'])->name('check-out');
    });

    // Visitor VIPs: registered and checked out at any checkpoint.
    Route::middleware('permission:manage vip visitors')->prefix('vip')->name('vip.')->group(function () {
        Route::get('/', [VipVisitController::class, 'index'])->name('index');
        Route::get('/register', [VipVisitController::class, 'create'])->name('create');
        Route::post('/register', [VipVisitController::class, 'store'])->name('store');
        Route::get('/{id}/ticket', [VipVisitController::class, 'ticket'])->whereNumber('id')->name('ticket');
        Route::post('/{id}/check-out', [VipVisitController::class, 'checkOut'])->whereNumber('id')->name('check-out');
    });
});