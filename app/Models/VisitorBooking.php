<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VisitorBooking extends Model
{
    protected $fillable = [
        'booking_code',
        'name',
        'visitor_mobile_number',
        'purpose',
        'purpose_other',
        'id_document_type',
        'id_document_other',
        'id_document_number',
        'meeting_with',
        'expected_date',
        'expected_time',
        'device_note',
        'status',
        'arrived_at',
        'visitor_visit_id',
        'created_by',
        'is_vip',
        'vip_title',
        'vip_headcount',
    ];

    protected $casts = [
        'expected_date' => 'date',
        'arrived_at' => 'datetime',
        'is_vip' => 'boolean',
    ];

    // VIP bookings stay out of every ordinary list and lookup, so the VIP's name never leaks.
    // The VIP screens ask for them with withoutGlobalScope('hide_vip').
    protected static function booted(): void
    {
        static::addGlobalScope('hide_vip', function ($query) {
            $query->where('visitor_bookings.is_vip', false);
        });
    }

    public function visit()
    {
        return $this->belongsTo(VisitorVisit::class, 'visitor_visit_id')->withoutGlobalScope('hide_vip');
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}