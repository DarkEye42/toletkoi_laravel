<?php

namespace Tests\Feature;

use App\Models\ContactUnlock;
use App\Models\Favorite;
use App\Models\Lead;
use App\Models\ListingStat;
use App\Models\ListingView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class ListingAnalyticsTest extends TestCase
{
    use CreatesDashboardFixtures;
    use RefreshDatabase;

    public function test_owner_can_view_per_listing_analytics(): void
    {
        $owner = $this->verifiedUser();
        $viewer = $this->verifiedUser();
        $listing = $this->publishedListing($owner, ['title' => 'Analytics Property']);

        ListingStat::create([
            'listing_id' => $listing->id,
            'view_count' => 42,
            'contact_count' => 3,
            'favorite_count' => 5,
            'inquiry_count' => 2,
            'last_viewed_at' => now(),
        ]);
        ListingView::create([
            'listing_id' => $listing->id,
            'user_id' => $viewer->id,
            'ip_address' => '127.0.0.1',
        ]);
        Favorite::create([
            'user_id' => $viewer->id,
            'listing_id' => $listing->id,
        ]);
        Favorite::create([
            'user_id' => $owner->id,
            'listing_id' => $listing->id,
        ]);
        Lead::create([
            'listing_id' => $listing->id,
            'user_id' => $viewer->id,
            'owner_id' => $owner->id,
            'status' => 'new',
            'message' => 'Please share details.',
        ]);
        ContactUnlock::create([
            'lead_id' => $listing->id,
            'user_id' => $viewer->id,
            'credits_used' => 5,
            'contact_type' => 'phone',
        ]);

        $this->actingAs($owner)
            ->get('/dashboard/listings/'.$listing->id.'/analytics')
            ->assertOk()
            ->assertSee('Analytics Property')
            ->assertSee('Listing Analytics')
            ->assertSee('42')
            ->assertViewHas('stats', fn (array $stats) => $stats['views'] === 42
                && $stats['favorites'] === 2
                && $stats['leads'] === 1
                && $stats['contact_unlocks'] === 1);
    }

    public function test_non_owner_cannot_view_listing_analytics(): void
    {
        $owner = $this->verifiedUser();
        $intruder = $this->verifiedUser();
        $listing = $this->publishedListing($owner);

        $this->actingAs($intruder)
            ->get('/dashboard/listings/'.$listing->id.'/analytics')
            ->assertForbidden();
    }

    public function test_listing_analytics_page_handles_a_listing_without_stats(): void
    {
        $owner = $this->verifiedUser();
        $listing = $this->publishedListing($owner);

        $this->actingAs($owner)
            ->get('/dashboard/listings/'.$listing->id.'/analytics')
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats) => $stats['views'] === 0
                && $stats['favorites'] === 0
                && $stats['leads'] === 0
                && $stats['contact_unlocks'] === 0);
    }
}
