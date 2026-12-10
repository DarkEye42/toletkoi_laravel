<?php

namespace App\Sms\Contracts;

interface SmsGateway
{
    public function send(string $phone, string $message): void;
}
