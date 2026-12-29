<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

// A staff member's request that someone else checks their gadgets in or out, with the one-time code.
class DelegationRequest extends Model
{
    protected $fillable = [
        'employee_id', 'direction', 'code', 'status', 'expires_at',
        'delegate_type', 'delegate_employee_id', 'delegate_name', 'delegate_department',
        'delegate_id_type', 'delegate_id_number', 'delegate_phone', 'requested_ip',
        'used_at', 'used_by', 'cancelled_at', 'retain_until',
    ];

    // No I, O or Q: they look like 1 and 0.
    private const LETTERS = 'ABCDEFGHJKLMNPRSTUVWXYZ';

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'retain_until' => 'date',
        ];
    }

    // Letter, three digits, letter (K482M). A code that was ever issued is never issued again.
    public static function freshCode(): string
    {
        for ($i = 0; $i < 500; $i++) {
            $code = self::LETTERS[random_int(0, strlen(self::LETTERS) - 1)]
                . random_int(100, 999)
                . self::LETTERS[random_int(0, strlen(self::LETTERS) - 1)];

            if (! static::where('code', $code)->exists()) {
                return $code;
            }
        }

        throw new \RuntimeException('No free delegation code could be made.');
    }

    public function scopeWaiting(Builder $query): Builder
    {
        return $query->where('status', 'active')->where('expires_at', '>', now());
    }

    // Still waiting to be used: not used, not cancelled, not past its 8 hours.
    public function isWaiting(): bool
    {
        return $this->status === 'active' && $this->expires_at->isFuture();
    }

    // What to show people: waiting, used, cancelled or expired.
    public function statusLabel(): string
    {
        if ($this->status === 'active') {
            return $this->expires_at->isFuture() ? 'Waiting' : 'Expired';
        }

        return ucfirst($this->status);
    }

    public function directionLabel(): string
    {
        return $this->direction === 'in' ? 'Check-in' : 'Check-out';
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function delegateEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'delegate_employee_id');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(DelegationRequestDevice::class);
    }

    public function usedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'used_by');
    }
}