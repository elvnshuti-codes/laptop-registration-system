<?php

namespace App\Support;

use App\Models\User;

// Which checkpoint area a signed-in person works in: Rig, Sample House or Standard House.
class Checkpoint
{
    public static function isRig(?User $user): bool
    {
        return $user !== null && ($user->location === 'Rig' || $user->hasRole('Rig Officer'));
    }

    // Where this person's staff device check-ins are recorded: 'rig' or 'entry'.
    public static function staffLocation(?User $user): string
    {
        return self::isRig($user) ? 'rig' : 'entry';
    }

    // The visitor area this person serves. Null = Administrator, who sees every area.
    public static function site(?User $user): ?string
    {
        if ($user === null || $user->hasRole('Administrator')) {
            return null;
        }

        if (self::isRig($user)) {
            return 'rig';
        }

        return $user->location === 'Sample House' ? 'sample_house' : 'standard_house';
    }

    public static function siteLabel(?string $site): string
    {
        return ['rig' => 'the Rig', 'sample_house' => 'the Sample House', 'standard_house' => 'Standard House'][$site] ?? 'Standard House';
    }
}