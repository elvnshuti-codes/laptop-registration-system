<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StaffEntry extends Model
{
    protected $fillable = [
        'token', 'employee_id', 'open_employee_id', 'location',
        'checked_in_by', 'checked_in_at', 'checked_out_by', 'checked_out_at',
        'close_reason', 'closed_by_admin',
        'checkout_code', 'open_checkout_code', 'phone', 'code_failures', 'code_locked_at',
    ];

    // Letters for the check-out code: no I, O or Q, which look like 1 and 0.
    private const LETTERS = 'ABCDEFGHJKLMNPRSTUVWXYZ';

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'code_locked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // A closed entry gives its code back: the unique column only holds codes of open entries.
        static::saving(function (StaffEntry $entry) {
            if ($entry->checked_out_at !== null) {
                $entry->open_checkout_code = null;
            }
        });
    }

    // A letter and three digits, like the guards' clock-out code. Never shared by two open entries and
    // never the same as this person's last code.
    public static function freshCode(int $employeeId): string
    {
        $previous = static::where('employee_id', $employeeId)->latest('id')->value('checkout_code');

        for ($i = 0; $i < 500; $i++) {
            $code = self::LETTERS[random_int(0, strlen(self::LETTERS) - 1)] . random_int(100, 999);

            if ($code === $previous) {
                continue;
            }

            $taken = static::where('open_checkout_code', $code)->exists()
                || static::whereNull('checked_out_at')->where('checkout_code', $code)->exists();

            if (! $taken) {
                return $code;
            }
        }

        throw new \RuntimeException('No free staff check-out code. Close old entries first.');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(StaffEntryDevice::class);
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function checkedOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_out_by');
    }

    // Still open, and opened on an earlier day: the employee left without checking out.
    public function isStale(): bool
    {
        return $this->checked_out_at === null && ! $this->checked_in_at->isToday();
    }
}