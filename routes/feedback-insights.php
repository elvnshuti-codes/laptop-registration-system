<?php

use App\Http\Controllers\FeedbackInsightsController;
use Illuminate\Support\Facades\Route;

// Visitor feedback insights: for people given "View feedback insights". The CSV also needs "CSV downloads".
Route::middleware(['auth', 'force.password.change', 'permission:view feedback insights'])
    ->prefix('reports/feedback')->name('feedbackinsights.')->group(function () {
        Route::get('/', [FeedbackInsightsController::class, 'index'])->name('index');
        Route::get('/csv', [FeedbackInsightsController::class, 'csv'])->middleware('permission:export reports')->name('csv');
    });