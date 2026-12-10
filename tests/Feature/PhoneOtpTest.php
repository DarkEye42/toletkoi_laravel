<?php

namespace Tests\Feature;

use App\Models\PhoneOtp;
use App\Sms\Drivers\FakeSmsDriver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class PhoneOtpTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

    public function test_send_stores_a_hashed_code_and_delivers_through_the_fake_driver(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)->post('/dashboard/verification/phone/send', ['phone' => '01712345678'])
            ->assertRedirect();

        $otp = PhoneOtp::sole();
        $plaintext = FakeSmsDriver::$lastCode;

        $this->assertSame($user->id, $otp->user_id);
        $this->assertSame('01712345678', $otp->phone);
        $this->assertNotNull($plaintext);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $plaintext);
        $this->assertStringStartsWith('$2y$', $otp->code);
        $this->assertNotSame($plaintext, $otp->code);
        $this->assertNull($otp->used_at);

        $sent = FakeSmsDriver::$sent;
        $this->assertCount(1, $sent);
        $this->assertSame('01712345678', $sent[0]['phone']);
    }

    public function test_verify_marks_the_profile_phone_verified_and_invalidates_the_code(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)->post('/dashboard/verification/phone/send', ['phone' => '01712345678']);
        $otp = PhoneOtp::sole();
        $code = FakeSmsDriver::$lastCode;

        $this->actingAs($user)->post('/dashboard/verification/phone/verify', [
            'phone' => '01712345678',
            'code' => $code,
        ])->assertRedirect();

        $this->assertNotNull($user->fresh()->profile->phone_verified_at);
        $this->assertSame('01712345678', $user->fresh()->profile->phone);
        $this->assertNotNull($otp->fresh()->used_at);
    }

    public function test_wrong_code_is_rejected_and_counts_as_an_attempt(): void
    {
        $user = $this->verifiedUser();
        $this->actingAs($user)->post('/dashboard/verification/phone/send', ['phone' => '01712345678']);
        $otp = PhoneOtp::sole();

        $this->actingAs($user)->post('/dashboard/verification/phone/verify', [
            'phone' => '01712345678',
            'code' => '000000',
        ])->assertSessionHasErrors('code');

        $this->assertSame(1, $otp->fresh()->attempts);
        $this->assertNull($user->fresh()->profile->phone_verified_at);
    }

    public function test_expired_code_is_rejected(): void
    {
        $user = $this->verifiedUser();
        $this->actingAs($user)->post('/dashboard/verification/phone/send', ['phone' => '01712345678']);
        $otp = PhoneOtp::sole();
        $code = FakeSmsDriver::$lastCode;

        PhoneOtp::query()->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($user)->post('/dashboard/verification/phone/verify', [
            'phone' => '01712345678',
            'code' => $code,
        ])->assertSessionHasErrors('code');
    }

    public function test_resend_is_blocked_within_the_cooldown(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)->post('/dashboard/verification/phone/send', ['phone' => '01712345678']);
        $this->actingAs($user)->post('/dashboard/verification/phone/send', ['phone' => '01712345678'])
            ->assertSessionHasErrors('phone');
    }

    public function test_sending_more_than_three_codes_in_fifteen_minutes_is_blocked(): void
    {
        $user = $this->verifiedUser();

        foreach (range(1, 3) as $i) {
            PhoneOtp::create([
                'user_id' => $user->id,
                'phone' => '01712345678',
                'code' => Hash::make('000000'),
                'expires_at' => now()->addMinutes(5),
                'last_sent_at' => now()->subMinutes($i),
            ]);
        }

        $this->actingAs($user)->post('/dashboard/verification/phone/send', ['phone' => '01712345678'])
            ->assertSessionHasErrors('phone');
    }
}
