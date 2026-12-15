<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;

// Text messages. Until the SMS gateway is connected at deployment, every message is only
// written to storage/logs/laravel.log. Connect the real gateway here and nothing else changes.
class Sms
{
    public static function send(string $to, string $message): void
    {
        Log::info('SMS (logged only, not sent)', ['to' => $to, 'message' => $message]);
    }
}