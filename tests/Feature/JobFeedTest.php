<?php

namespace Tests\Feature;

use App\Models\KoifindApplication;
use App\Models\KoifindRequest;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class JobFeedTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

    private function makeRequest(int $userId, array $overrides = []): KoifindRequest
    {
        return KoifindRequest::create(array_merge([
            'user_id' => $userId,
            'status' => KoifindRequest::STATUS_PENDING,
            'criteria' => [
                'title' => '2BR in Dhanmondi',
                'listing_type' => 'rent',
                'bedrooms' => 2,
            ],
            'budget_min' => 10000,
            'budget_max' => 20000,
            'preferred_area' => 'Dhanmondi',
            'bounty' => 1500,
            'bounty_negotiable' => false,
        ], $overrides));
    }

    private function makeApplication(KoifindRequest $request, int $userId, array $overrides = []): KoifindApplication
    {
        return KoifindApplication::create(array_merge([
            'koifind_request_id' => $request->id,
            'user_id' => $userId,
            'message' => 'I can find this flat.',
            'offered_bounty' => null,
            'completion_date' => now()->addDays(7)->toDateString(),
            'status' => KoifindApplication::STATUS_PENDING,
        ], $overrides));
    }

    public function test_koifind_request_supports_bounty_application_fields_and_job_url(): void
    {
        $user = $this->verifiedUser();
        $hunter = $this->verifiedUser();
        $request = $this->makeRequest($user->id);

        $this->assertSame('1500.00', $request->bounty);
        $this->assertFalse($request->bounty_negotiable);
        $this->assertSame(Str::slug($request->title), $request->slug);
        $this->assertSame(
            route('jobs.show', ['slug' => $request->slug, 'koifindRequest' => $request->id]),
            $request->getUrl()
        );

        $application = $this->makeApplication($request, $hunter->id, [
            'offered_bounty' => 2200,
            'completion_date' => '2026-12-31',
        ]);

        $this->assertCount(1, $request->fresh()->applications);
        $this->assertSame('2200.00', $application->offered_bounty);
        $this->assertSame('2026-12-31', $application->completion_date->toDateString());
        $this->assertSame(KoifindApplication::STATUS_PENDING, $application->status);
    }

    public function test_koifind_request_title_falls_back_to_bedrooms_and_type(): void
    {
        $user = $this->verifiedUser();

        $request = $this->makeRequest($user->id, [
            'criteria' => ['bedrooms' => 3, 'listing_type' => 'family'],
        ]);

        $this->assertSame('3 Room For Family', $request->title);

        $request->criteria = ['title' => '', 'bedrooms' => 2, 'listing_type' => 'rent'];
        $request->save();
        $this->assertSame('2 Room For Rent', $request->fresh()->title);

        $request->criteria = [];
        $request->save();
        $this->assertSame('KoiFind Request', $request->fresh()->title);

        $request->criteria = ['title' => 'Explicit Title', 'bedrooms' => 2];
        $request->save();
        $this->assertSame('Explicit Title', $request->fresh()->title);
    }

    public function test_koifind_request_bounty_negotiable_defaults_to_false(): void
    {
        $user = $this->verifiedUser();
        $request = KoifindRequest::create([
            'user_id' => $user->id,
            'status' => KoifindRequest::STATUS_PENDING,
            'criteria' => ['title' => 'Default bounty flags'],
        ]);

        $this->assertFalse($request->fresh()->bounty_negotiable);
    }

    public function test_application_status_scopes_and_unique_user_per_request(): void
    {
        $owner = $this->verifiedUser();
        $hunterA = $this->verifiedUser();
        $hunterB = $this->verifiedUser();
        $request = $this->makeRequest($owner->id);

        $pending = $this->makeApplication($request, $hunterA->id);
        $accepted = $this->makeApplication($request, $hunterB->id, [
            'status' => KoifindApplication::STATUS_ACCEPTED,
        ]);

        $this->assertSame([$pending->id], KoifindApplication::pending()->pluck('id')->all());
        $this->assertSame([$accepted->id], KoifindApplication::accepted()->pluck('id')->all());
        $this->assertSame([], KoifindApplication::rejected()->pluck('id')->all());

        $this->expectException(QueryException::class);
        $this->makeApplication($request, $hunterA->id);
    }
}
