<?php

namespace Tests\Feature;

use App\Models\FunnelEvent;
use App\Services\FunnelRecorder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class FunnelEventTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

    public function test_the_stage_enum_contains_all_twelve_spec_stages(): void
    {
        $expected = ['visitor', 'registration', 'profile_completion', 'search', 'listing_view',
            'favorite', 'contact_attempt', 'contact_unlock', 'owner_response', 'visit',
            'rental', 'repeat_engagement'];

        $this->assertSame($expected, FunnelEvent::STAGES);
    }

    public function test_listing_view_records_an_event_with_the_session_hash(): void
    {
        $owner = $this->verifiedUser();
        $listing = $this->publishedListing($owner);

        $url = "/listing/{$listing->district->slug}/{$listing->area->slug}/{$listing->propertyType->slug}/{$listing->propertySubtype->slug}/{$listing->slug}";
        $this->get($url)->assertOk();

        $event = FunnelEvent::where('stage', 'listing_view')->sole();
        $this->assertNotEmpty($event->session_hash);
        $this->assertNull($event->user_id);
        $this->assertSame($listing->id, $event->listing_id);
    }

    public function test_registration_event_carries_both_session_hash_and_user_id(): void
    {
        $this->get('/');
        $this->post('/register', [
            'name' => 'A',
            'email' => 'a@example.com',
            'phone' => '01712345678',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'tenant',
        ]);

        $event = FunnelEvent::where('stage', 'registration')->sole();
        $this->assertNotNull($event->user_id);
        $this->assertNotEmpty($event->session_hash);
    }

    public function test_recorder_failure_does_not_break_the_host_request(): void
    {
        $owner = $this->verifiedUser();
        $listing = $this->publishedListing($owner);

        $this->app->bind(FunnelRecorder::class, fn () => new class extends FunnelRecorder
        {
            protected function persist(array $attributes): void
            {
                throw new \RuntimeException('analytics down');
            }
        });

        $url = "/listing/{$listing->district->slug}/{$listing->area->slug}/{$listing->propertyType->slug}/{$listing->propertySubtype->slug}/{$listing->slug}";
        $this->get($url)->assertOk();

        $this->assertSame(0, FunnelEvent::count());
    }

    public function test_search_records_only_page_loads_not_ajax(): void
    {
        $this->get('/search?q=apartment')->assertOk();
        $this->assertGreaterThanOrEqual(1, FunnelEvent::where('stage', 'search')->count());

        $before = FunnelEvent::where('stage', 'search')->count();
        $this->getJson('/api/search?q=apartment');
        $this->assertSame($before, FunnelEvent::where('stage', 'search')->count());
    }
}
