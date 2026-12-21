<?php

use App\Http\Controllers\AuditLogController;
use Illuminate\Support\Facades\Route;

// The audit log (Administrator).
Route::middleware(['auth', 'force.password.change', 'permission:manage users'])
    ->get('/admin/audit-log', [AuditLogController::class, 'index'])->name('audit.index');