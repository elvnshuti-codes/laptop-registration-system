<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuardUnit extends Model
{
    protected $fillable = ['name', 'label', 'is_police', 'is_active'];

    protected $casts = ['is_police' => 'boolean', 'is_active' => 'boolean'];

    public function guards()
    {
        return $this->hasMany(Guard::class);
    }

    // The guard-desk users who handle this unit.
    public function users()
    {
        return $this->belongsToMany(User::class, 'guard_unit_user', 'guard_unit_id', 'user_id');
    }
}