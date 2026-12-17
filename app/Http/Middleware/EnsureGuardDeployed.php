<?php

namespace App\Http\Middleware;

use App\Support\GuardAccess;
use Closure;
use Illuminate\Http\Request;

// Used as guard.deployed:main_gate (or several checkpoints). Only affects security guard logins:
// a guard may open a checkpoint screen only if they are clocked in and deployed there today.
class EnsureGuardDeployed
{
    public function handle(Request $request, Closure $next, string ...$checkpoints)
    {
        $user = $request->user();

        if (! $user || ! GuardAccess::restricted($user)) {
            return $next($request);
        }

        $decision = GuardAccess::decide($user, $checkpoints, GuardAccess::kiosk($request));

        if ($decision['ok']) {
            GuardAccess::applyLocation($user, $decision['checkpoint']);

            return $next($request);
        }

        return response()->view('guard-access.blocked', GuardAccess::blockedData($decision), 403);
    }
}