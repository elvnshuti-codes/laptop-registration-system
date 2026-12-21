<?php

namespace App\Support;

use App\Models\Guard;
use App\Models\GuardUnit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// Limits a guard-desk user to the units the administrator gave them.
// Administrators are never limited. A user with no unit chosen handles every unit.
class GuardUnitScope
{
    // The unit ids this user may handle, or null for all units.
    public static function ids(?User $user): ?array
    {
        if (! $user || $user->can('manage guard setup')) {
            return null;
        }

        $ids = DB::table('guard_unit_user')->where('user_id', $user->id)->pluck('guard_unit_id')->map(fn ($id) => (int) $id)->all();

        return $ids ?: null;
    }

    public static function allows(?User $user, Guard $guard): bool
    {
        $ids = self::ids($user);

        return $ids === null || in_array((int) $guard->guard_unit_id, $ids, true);
    }

    // For messages: "Bweyogerere Police Guards", or null when the user handles every unit.
    public static function names(?User $user): ?string
    {
        $ids = self::ids($user);

        return $ids === null ? null : GuardUnit::whereIn('id', $ids)->orderBy('name')->pluck('name')->implode(', ');
    }

    // Only officers of the user's units.
    public static function limitGuards($query, ?User $user, string $column = 'guard_unit_id')
    {
        $ids = self::ids($user);

        return $ids === null ? $query : $query->whereIn($column, $ids);
    }

    // Only duties of officers of the user's units.
    public static function limitDuties($query, ?User $user)
    {
        $ids = self::ids($user);

        return $ids === null ? $query : $query->whereHas('officer', fn ($g) => $g->whereIn('guard_unit_id', $ids));
    }
}