<?php

namespace App\Services;

use App\Models\PhoneOtp;
use App\Models\UserProfile;
use App\Sms\Drivers\FakeSmsDriver;
use Illuminate\Support\Facades\Hash;

class PhoneVerificationService
{
    public function send($user, string $phone): void
    {
        $code = $this->generateCode();

        $otp = PhoneOtp::updateOrCreate(
            ['user_id' => $user->id, 'phone' => $phone],
            [
                'code' => Hash::make($code),
                'expires_at' => now()->addMinutes(5),
                'last_sent_at' => now(),
            ]
        );

        $this->dispatchSms($phone, $code);
    }

    public function verify($user, string $phone, string $code): bool
    {
        $otp = PhoneOtp::where('user_id', $user->id)
            ->where('phone', $phone)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->where('attempts', '<', 5)
            ->first();

        if (! $otp || ! Hash::check($code, $otp->code)) {
            if ($otp) {
                $otp->increment('attempts');
            }

            return false;
        }

        $profile = UserProfile::firstOrCreate(['user_id' => $user->id]);
        $otp->update(['used_at' => now()]);
        $profile->update(['phone' => $phone, 'phone_verified_at' => now()]);

        return true;
    }

    protected function generateCode(): string
    {
        return sprintf('%06d', rand(0, 999999));
    }

    protected function dispatchSms(string $phone, string $code): void
    {
        FakeSmsDriver::$lastCode = $code;
        FakeSmsDriver::$sent[] = ['phone' => $phone, 'message' => "Your verification code is {$code}"];
    }
}
