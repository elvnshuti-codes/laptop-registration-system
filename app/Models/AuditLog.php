<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'user_name', 'event', 'description', 'ip', 'data', 'created_at'];

    protected $casts = ['data' => 'array', 'created_at' => 'datetime'];

    // The events, with the name shown on the screen. 'bad' ones are shown in red.
    public const EVENTS = [
        'login_success' => ['Signed in', false],
        'login_failed' => ['Wrong password', true],
        'login_locked' => ['Sign-in blocked', true],
        'password_changed' => ['Password changed', false],
        'user_created' => ['User created', false],
        'user_updated' => ['User or roles changed', false],
        'user_deleted' => ['User deleted', true],
        'permissions_changed' => ['Permissions changed', false],
        'kiosk_set' => ['Kiosk set', false],
        'kiosk_cleared' => ['Kiosk cleared', false],
        'unit_handlers_changed' => ['Unit handlers changed', false],
        'guard_card_reissued' => ['Guard card reissued', false],
        'guard_login_created' => ['Guard login created', false],
        'guard_switched' => ['Guard switched on or off', false],
        'ticket_reprinted' => ['Duty ticket reprinted', false],
        'guard_wrong_code' => ['Wrong clock-out code', true],
        'access_decided' => ['Guard access decided', false],
    ];

    // Write one line. A problem with the log never stops the real work.
    public static function record(string $event, string $description, array $data = [], ?User $user = null): void
    {
        try {
            $user = $user ?? auth()->user();

            static::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'event' => $event,
                'description' => mb_substr($description, 0, 500),
                'ip' => request()?->ip(),
                'data' => $data ?: null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Audit log could not be written', ['event' => $event, 'error' => $e->getMessage()]);
        }
    }
}