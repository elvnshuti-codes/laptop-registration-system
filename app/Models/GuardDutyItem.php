<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuardDutyItem extends Model
{
    protected $fillable = [
        'guard_duty_id', 'guard_equipment_id', 'quantity', 'seal_numbers', 'note', 'returned_at', 'not_returned_reason',
    ];

    protected $casts = ['returned_at' => 'datetime'];

    public function duty() { return $this->belongsTo(GuardDuty::class, 'guard_duty_id'); }
    public function equipment() { return $this->belongsTo(GuardEquipment::class, 'guard_equipment_id'); }
}