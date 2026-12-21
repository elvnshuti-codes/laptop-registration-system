<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\GuardAccessRequest;
use App\Support\GuardAccess;
use App\Support\GuardUnitScope;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// Security guards: why a screen is closed, asking for access, and the supervisor's decision.
class GuardAccessController extends Controller
{
    // Where a guard is sent after login when the checkpoint cannot open straight away.
    public function status(Request $request)
    {
        $user = $request->user();

        if (! GuardAccess::restricted($user)) {
            return redirect('/');
        }

        $kiosk = GuardAccess::kiosk($request);
        $guard = GuardAccess::guardFor($user);
        $duty = $guard->is_active ? GuardAccess::openDuty($guard) : null;
        $candidate = $kiosk ?: $duty?->post?->checkpoint;

        if ($candidate) {
            $decision = GuardAccess::decide($user, [$candidate], $kiosk);

            if ($decision['ok']) {
                return redirect()->route(GuardAccess::HOME[$candidate]);
            }
        } else {
            $decision = [
                'ok' => false, 'wanted' => null, 'duty' => $duty,
                'reason' => ! $guard->is_active ? 'off' : (! $duty ? 'no_duty' : 'no_checkpoint'),
            ];
        }

        return view('guard-access.blocked', GuardAccess::blockedData($decision));
    }

    public function request(Request $request)
    {
        $data = $request->validate([
            'checkpoint' => ['required', Rule::in(array_keys(GuardAccess::CHECKPOINTS))],
            'reason' => 'nullable|string|max:255',
        ]);

        $user = $request->user();
        abort_unless(GuardAccess::restricted($user), 403);

        $guard = GuardAccess::guardFor($user);
        $duty = $guard->is_active ? GuardAccess::openDuty($guard) : null;

        if (! $duty) {
            return back()->with('error', 'Clock in at the guard desk first.');
        }

        if ($duty->post?->checkpoint === $data['checkpoint']) {
            return back()->with('error', 'You are already deployed there.');
        }

        $exists = GuardAccessRequest::where('guard_duty_id', $duty->id)->where('checkpoint', $data['checkpoint'])
            ->whereIn('status', ['pending', 'approved'])->exists();

        if ($exists) {
            return back()->with('error', 'A request for this checkpoint is already open.');
        }

        GuardAccessRequest::create([
            'user_id' => $user->id,
            'guard_duty_id' => $duty->id,
            'checkpoint' => $data['checkpoint'],
            'reason' => filled($data['reason'] ?? null) ? trim($data['reason']) : null,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Request sent. A supervisor or administrator will decide.');
    }

    // For people the administrator allowed to decide.
    public function requests(Request $request)
    {
        $with = ['user', 'duty.officer', 'duty.post', 'decidedBy'];
        $ids = GuardUnitScope::ids($request->user());
        $mine = fn ($q) => $ids === null ? $q : $q->whereHas('duty.officer', fn ($g) => $g->whereIn('guard_unit_id', $ids));

        return view('guard-access.requests', [
            'pending' => $mine(GuardAccessRequest::with($with)->where('status', 'pending'))->oldest()->get(),
            'recent' => $mine(GuardAccessRequest::with($with)->where('status', '!=', 'pending'))->latest('decided_at')->limit(30)->get(),
        ]);
    }

    public function approve(Request $request, GuardAccessRequest $accessRequest)
    {
        return $this->decide($request, $accessRequest, 'approved');
    }

    public function decline(Request $request, GuardAccessRequest $accessRequest)
    {
        return $this->decide($request, $accessRequest, 'declined');
    }

    private function decide(Request $request, GuardAccessRequest $accessRequest, string $status)
    {
        if ($accessRequest->status !== 'pending') {
            return back()->with('error', 'That request was already decided.');
        }

        $accessRequest->loadMissing('duty.officer');
        if ($accessRequest->duty?->officer && ! GuardUnitScope::allows($request->user(), $accessRequest->duty->officer)) {
            return back()->with('error', 'That request belongs to a unit you do not handle.');
        }

        $accessRequest->update(['status' => $status, 'decided_by' => $request->user()->id, 'decided_at' => now()]);
        AuditLog::record('access_decided', ucfirst($status) . ' access to ' . (GuardAccess::CHECKPOINTS[$accessRequest->checkpoint] ?? $accessRequest->checkpoint)
            . ' for ' . ($accessRequest->duty?->officer?->display_name ?? 'an officer') . '.');

        return back()->with('success', $status === 'approved'
            ? 'Approved. It lasts until the officer clocks out.'
            : 'Declined.');
    }
}