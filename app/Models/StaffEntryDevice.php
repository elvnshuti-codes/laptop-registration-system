<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StaffEntryDevice extends Model
{
    protected $fillable = [
        'staff_entry_id', 'staff_device_id', 'open_device_id', 'checked_out_at',
        'close_reason', 'admin_request_id', 'added_at',
    ];

    protected function casts(): array
    {
        return ['checked_out_at' => 'datetime', 'added_at' => 'datetime', 'left_recorded_at' => 'datetime'];
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(StaffEntry::class, 'staff_entry_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(StaffDevice::class, 'staff_device_id');
    }

    // The day this device came in: when it was added, or when its entry started for older rows.
    public function addedOn(): ?\Illuminate\Support\Carbon
    {
        return $this->added_at ?? $this->entry?->checked_in_at;
    }

    // Marked inside since an earlier day.
    public function isFromEarlierDay(): bool
    {
        $day = $this->addedOn();

        return $day !== null && ! $day->isToday();
    }

    // The Admin approval this device was admitted with, if any.
    public function adminRequest(): BelongsTo
    {
        return $this->belongsTo(StaffDeviceRequest::class, 'admin_request_id');
    }
}