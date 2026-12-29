<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DelegationRequestDevice extends Model
{
    protected $fillable = ['delegation_request_id', 'staff_device_id'];

    public function request(): BelongsTo
    {
        return $this->belongsTo(DelegationRequest::class, 'delegation_request_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(StaffDevice::class, 'staff_device_id');
    }
}