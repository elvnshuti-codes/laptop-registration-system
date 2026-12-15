<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuardDuty extends Model
{
    // Letters that cannot be mistaken for digits or each other (no I, O or Q).
    private const LETTERS = 'ABCDEFGHJKLMNPRSTUVWXYZ';

    protected $fillable = [
        'guard_id', 'duty_date', 'guard_post_id', 'guard_shift_id', 'phone', 'checkout_code',
        'open_guard_id', 'checked_in_by', 'checked_in_at', 'checked_out_at', 'checked_out_by',
    ];

    protected $casts = [
        'duty_date' => 'date',
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
    ];

    public function officer() { return $this->belongsTo(Guard::class, 'guard_id'); }
    public function post() { return $this->belongsTo(GuardPost::class, 'guard_post_id'); }
    public function shift() { return $this->belongsTo(GuardShift::class, 'guard_shift_id'); }
    public function items() { return $this->hasMany(GuardDutyItem::class); }
    public function checkedInBy() { return $this->belongsTo(User::class, 'checked_in_by'); }
    public function checkedOutBy() { return $this->belongsTo(User::class, 'checked_out_by'); }

    public function isOpen(): bool
    {
        return $this->open_guard_id !== null;
    }

    // Whole minutes between clock-in and clock-out; null while the officer is still on duty.
    public function minutesWorked(): ?int
    {
        if (! $this->checked_out_at) {
            return null;
        }

        return max(0, (int) floor($this->checked_in_at->diffInMinutes($this->checked_out_at, true)));
    }

    public static function hoursLabel(int $minutes): string
    {
        return intdiv($minutes, 60) . ' h ' . str_pad((string) ($minutes % 60), 2, '0', STR_PAD_LEFT) . ' min';
    }

    // One letter and three digits, e.g. K482. Never used twice on the same day, and never the
    // same as the code this officer was given on their previous duty.
    public static function freshCode(int $guardId, string $date): string
    {
        $previous = static::where('guard_id', $guardId)->latest('id')->value('checkout_code');

        for ($i = 0; $i < 200; $i++) {
            $code = self::LETTERS[random_int(0, strlen(self::LETTERS) - 1)] . random_int(100, 999);

            if ($code !== $previous && ! static::where('duty_date', $date)->where('checkout_code', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('No free clock-out code is left for today.');
    }
}