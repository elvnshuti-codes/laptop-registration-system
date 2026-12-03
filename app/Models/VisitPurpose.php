<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitPurpose extends Model
{
    protected $fillable = ['name', 'is_system', 'is_testing', 'is_security', 'is_delivery', 'at_main', 'at_rig'];

    protected $casts = [
        'is_system' => 'boolean',
        'is_testing' => 'boolean',
        'is_security' => 'boolean',
        'is_delivery' => 'boolean',
        'at_main' => 'boolean',
        'at_rig' => 'boolean',
    ];

    // Names for the dropdowns, alphabetical, with the built-in "Other" always last.
    // $site is 'main' (Gate) or 'rig': only the purposes offered there are listed.
    public static function options(string $site = 'main')
    {
        return static::where($site === 'rig' ? 'at_rig' : 'at_main', true)
            ->orderBy('is_system')->orderBy('name')->pluck('name');
    }

    // Names of the purposes that send visitors to Sample Reception.
    public static function testingNames()
    {
        return static::where('is_testing', true)->pluck('name');
    }

    // Purposes flagged as Security (uniformed officers on duty).
    public static function securityNames()
    {
        return static::where('is_security', true)->pluck('name');
    }

    // Purposes flagged as Delivery (goods brought to an individual or to UNBS Stores).
    public static function deliveryNames()
    {
        return static::where('is_delivery', true)->pluck('name');
    }
}