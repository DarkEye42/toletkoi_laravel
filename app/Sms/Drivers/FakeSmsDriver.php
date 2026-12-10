<?php

namespace App\Sms\Drivers;

use App\Sms\Contracts\SmsGateway;

class FakeSmsDriver implements SmsGateway
{
    public static array $sent = [];

    public static ?string $lastCode = null;

    public function send(string $phone, string $message): void
    {
        self::$sent[] = ['phone' => $phone, 'message' => $message];

        if (self::$lastCode === null) {
            preg_match('/\d{6}/', $message, $matches);
            if (isset($matches[0])) {
                self::$lastCode = $matches[0];
            }
        }
    }
}
