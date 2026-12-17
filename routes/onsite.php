<?php

use App\Http\Controllers\OnSiteController;
use Illuminate\Support\Facades\Route;

// Who is on site now. Anyone who can see an area's reports or records, or all areas.
Route::middleware(['auth', 'force.password.change', 'permission:view all areas|view reports|view visitor records'])
    ->get('/on-site', [OnSiteController::class, 'index'])->name('onsite.index');