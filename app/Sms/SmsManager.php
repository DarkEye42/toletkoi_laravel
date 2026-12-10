<?php

namespace App\Sms;

use App\Sms\Drivers\FakeSmsDriver;
use App\Sms\Drivers\LogSmsDriver;
use Illuminate\Support\Manager;

class SmsManager extends Manager
{
    public function getDefaultDriver(): string
    {
        return 'log';
    }

    public function createLogDriver(): LogSmsDriver
    {
        return $this->createDriver('log');
    }

    public function createFakeDriver(): FakeSmsDriver
    {
        return $this->createDriver('fake');
    }

    public function driver($name = null)
    {
        return parent::driver($name);
    }
}
