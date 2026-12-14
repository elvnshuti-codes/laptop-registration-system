<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuardEquipment extends Model
{
    protected $table = 'guard_equipment';

    protected $fillable = ['name', 'is_firearm', 'is_active'];

    protected $casts = ['is_firearm' => 'boolean', 'is_active' => 'boolean'];
}