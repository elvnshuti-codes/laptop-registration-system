<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Guard extends Model
{
    protected $fillable = ['serial_no', 'full_name', 'guard_number', 'phone', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    // The secret code printed as the card's barcode. Never shown as text.
    public static function newCardCode(): string
    {
        do {
            $code = 'UNBS-G-' . Str::upper(Str::random(10));
        } while (static::where('card_code', $code)->exists());

        return $code;
    }

    // The login account of this officer, if one was created.
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function duties()
    {
        return $this->hasMany(GuardDuty::class);
    }
}