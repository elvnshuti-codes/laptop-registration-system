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

    public function duties()
    {
        return $this->hasMany(GuardDuty::class);
    }
}