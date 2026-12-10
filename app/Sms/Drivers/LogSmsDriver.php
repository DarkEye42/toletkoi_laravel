<?php

namespace App\Sms\Drivers;

use App\Sms\Contracts\SmsGateway;

class LogSmsDriver implements SmsGateway
{
    public function send(string $phone, string $message): void
    {
        \Log::info("SMS sent to {$phone}: {$message}");
    }
}
