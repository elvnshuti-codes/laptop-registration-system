<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuardDuty extends Model
{
    protected $fillable = [
        'guard_id', 'duty_date', 'guard_post_id', 'guard_shift_id', 'phone', 'checkout_code',
        'open_guard_id', 'checked_in_by', 'checked_in_at', 'checked_out_at', 'checked_out_by',
    ];

    protected $casts = [
        'duty_date' => 'date',
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
    ];

    public function guard() { return $this->belongsTo(Guard::class); }
    public function post() { return $this->belongsTo(GuardPost::class, 'guard_post_id'); }
    public function shift() { return $this->belongsTo(GuardShift::class, 'guard_shift_id'); }
    public function items() { return $this->hasMany(GuardDutyItem::class); }
    public function checkedInBy() { return $this->belongsTo(User::class, 'checked_in_by'); }
    public function checkedOutBy() { return $this->belongsTo(User::class, 'checked_out_by'); }
}