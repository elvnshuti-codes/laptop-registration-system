<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuardAccessRequest extends Model
{
    protected $fillable = ['user_id', 'guard_duty_id', 'checkpoint', 'reason', 'status', 'decided_by', 'decided_at'];

    protected $casts = ['decided_at' => 'datetime'];

    public function user() { return $this->belongsTo(User::class); }
    public function duty() { return $this->belongsTo(GuardDuty::class, 'guard_duty_id'); }
    public function decidedBy() { return $this->belongsTo(User::class, 'decided_by'); }
}