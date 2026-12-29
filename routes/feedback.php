<?php

use App\Http\Controllers\FeedbackController;
use Illuminate\Support\Facades\Route;

// Public feedback pages: no sign-in. This is the only part of the system meant to be reachable from the internet.
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/feedback/{token}', [FeedbackController::class, 'show'])
        ->where('token', '[A-Za-z0-9]{24}')->name('feedback.show');

    Route::post('/feedback/{token}', [FeedbackController::class, 'store'])
        ->where('token', '[A-Za-z0-9]{24}')->name('feedback.store');
}); 