<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Guard extends Model
{
    protected $fillable = ['serial_no', 'full_name', 'guard_number', 'phone', 'is_active', 'guard_unit_id', 'rank_title'];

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

    // SWATT or a police unit.
    public function unit()
    {
        return $this->belongsTo(GuardUnit::class, 'guard_unit_id');
    }

    public function duties()
    {
        return $this->hasMany(GuardDuty::class);
    }

    public function isPolice(): bool
    {
        return (bool) $this->unit?->is_police;
    }

    // "PC SESINDE HENRY": the rank in front of the name when there is one.
    public function getDisplayNameAttribute(): string
    {
        return trim(($this->rank_title ? $this->rank_title . ' ' : '') . $this->full_name);
    }

    // Police officers are numbered 01, 02...; others show the number as stored.
    public function getSerialLabelAttribute(): string
    {
        if (! $this->serial_no) {
            return '';
        }

        return $this->isPolice() ? str_pad((string) $this->serial_no, 2, '0', STR_PAD_LEFT) : (string) $this->serial_no;
    }
}