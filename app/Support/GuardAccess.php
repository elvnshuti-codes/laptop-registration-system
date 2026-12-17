<?php

namespace App\Support;

use App\Models\Guard;
use App\Models\GuardAccessRequest;
use App\Models\GuardDuty;
use App\Models\User;
use Illuminate\Http\Request;

// Which checkpoint a security guard may use: the one they are deployed at today.
class GuardAccess
{
    public const CHECKPOINTS = [
        'main_gate' => 'Main Gate',
        'standard_entry' => 'Standard House entrance',
        'sample_entry' => 'Sample House entrance',
        'rig' => 'Rig',
    ];

    // The menu group each checkpoint belongs to.
    public const GROUPS = ['main_gate' => 'Main Gate', 'standard_entry' => 'Entry', 'sample_entry' => 'Entry', 'rig' => 'Rig'];

    // Where a guard lands for each checkpoint.
    public const HOME = ['main_gate' => 'gate.home', 'standard_entry' => 'entry.index', 'sample_entry' => 'entry.index', 'rig' => 'rig.index'];

    // The "location" the existing Entry and Rig screens expect.
    public const LOCATION = ['standard_entry' => 'Standard House', 'sample_entry' => 'Sample House', 'rig' => 'Rig'];

    public static function guardFor(User $user): ?Guard
    {
        return Guard::where('user_id', $user->id)->first();
    }

    // A guard login is limited to its deployment. Anyone allowed to approve requests is never limited.
    public static function restricted(User $user): bool
    {
        return self::guardFor($user) !== null && ! $user->can('approve guard access');
    }

    public static function openDuty(Guard $guard): ?GuardDuty
    {
        return GuardDuty::with('post')->where('open_guard_id', $guard->id)->first();
    }

    // The checkpoint this browser was set up for by the administrator, if any.
    public static function kiosk(Request $request): ?string
    {
        $value = $request->cookie('kiosk_checkpoint');

        return is_string($value) && isset(self::CHECKPOINTS[$value]) ? $value : null;
    }

    // May this guard use a screen that belongs to one of $checkpoints, on this kiosk?
    public static function decide(User $user, array $checkpoints, ?string $kiosk): array
    {
        $guard = self::guardFor($user);
        $wanted = $kiosk ?: ($checkpoints[0] ?? null);
        $result = fn (bool $ok, ?string $reason, ?GuardDuty $duty = null, ?string $used = null) => [
            'ok' => $ok, 'reason' => $reason, 'duty' => $duty, 'wanted' => $wanted, 'checkpoint' => $used,
        ];

        if (! $guard || ! $guard->is_active) {
            return $result(false, 'off');
        }

        $duty = self::openDuty($guard);
        if (! $duty) {
            return $result(false, 'no_duty');
        }

        // On a kiosk set up for one checkpoint, only that checkpoint counts.
        $effective = $kiosk ? array_values(array_intersect($checkpoints, [$kiosk])) : $checkpoints;

        $deployed = $duty->post?->checkpoint;
        if ($deployed && in_array($deployed, $effective, true)) {
            return $result(true, null, $duty, $deployed);
        }

        if ($effective) {
            $approved = GuardAccessRequest::where('guard_duty_id', $duty->id)->where('status', 'approved')
                ->whereIn('checkpoint', $effective)->value('checkpoint');
            if ($approved) {
                return $result(true, null, $duty, $approved);
            }
        }

        return $result(false, 'elsewhere', $duty);
    }

    // Menu groups a guard may see: where they are deployed, plus anything approved for this duty.
    public static function menuGroups(User $user, ?string $kiosk): array
    {
        $guard = self::guardFor($user);
        if (! $guard || ! $guard->is_active || ! ($duty = self::openDuty($guard))) {
            return [];
        }

        $allowed = array_filter([$duty->post?->checkpoint]);
        $allowed = array_merge($allowed, GuardAccessRequest::where('guard_duty_id', $duty->id)
            ->where('status', 'approved')->pluck('checkpoint')->all());

        if ($kiosk) {
            $allowed = array_intersect($allowed, [$kiosk]);
        }

        return array_values(array_unique(array_filter(array_map(fn ($c) => self::GROUPS[$c] ?? null, $allowed))));
    }

    // The existing screens read the user's location. For a guard it comes from today's deployment,
    // for this request only: it is never saved.
    public static function applyLocation(User $user, ?string $checkpoint): void
    {
        if ($checkpoint && isset(self::LOCATION[$checkpoint])) {
            $user->setAttribute('location', self::LOCATION[$checkpoint]);
            $user->syncOriginalAttribute('location');
        }
    }

    // After login: straight to the checkpoint, or to the page that explains why not.
    public static function landingUrl(User $user, ?string $kiosk): string
    {
        $guard = self::guardFor($user);
        $duty = $guard && $guard->is_active ? self::openDuty($guard) : null;
        $candidate = $kiosk ?: $duty?->post?->checkpoint;

        if ($candidate && self::decide($user, [$candidate], $kiosk)['ok']) {
            return route(self::HOME[$candidate]);
        }

        return route('guardaccess.status');
    }

    // What the "access needed" page shows.
    public static function blockedData(array $decision, ?User $user = null): array
    {
        $accessRequest = null;
        if ($decision['duty'] && $decision['wanted']) {
            $accessRequest = GuardAccessRequest::where('guard_duty_id', $decision['duty']->id)
                ->where('checkpoint', $decision['wanted'])->latest('id')->first();
        }

        return [
            'reason' => $decision['reason'],
            'duty' => $decision['duty'],
            'wanted' => $decision['wanted'],
            'accessRequest' => $accessRequest,
        ];
    }
}