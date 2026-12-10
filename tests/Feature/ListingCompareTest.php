<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class ListingCompareTest extends TestCase
{
    use CreatesDashboardFixtures;
    use RefreshDatabase;

    public function test_user_can_add_a_published_listing_to_the_comparison(): void
    {
        $owner = $this->verifiedUser();
        $user = $this->verifiedUser();
        $listing = $this->publishedListing($owner);

        $this->actingAs($user)
            ->post('/dashboard/compare/'.$listing->id)
            ->assertRedirect()
            ->assertSessionHas('dashboard.compare', [$listing->id]);
    }

    public function test_comparison_is_limited_to_four_listings(): void
    {
        $owner = $this->verifiedUser();
        $user = $this->verifiedUser();
        $listings = collect(range(1, 5))->map(
            fn (int $index) => $this->publishedListing($owner, ['title' => 'Comparison Listing '.$index])
        );

        $this->actingAs($user)
            ->withSession(['dashboard.compare' => $listings->take(4)->pluck('id')->all()])
            ->post('/dashboard/compare/'.$listings->last()->id)
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertCount(4, session('dashboard.compare'));
    }

    public function test_user_can_remove_a_listing_from_the_comparison(): void
    {
        $owner = $this->verifiedUser();
        $user = $this->verifiedUser();
        $listing = $this->publishedListing($owner);

        $this->actingAs($user)
            ->withSession(['dashboard.compare' => [$listing->id]])
            ->delete('/dashboard/compare/'.$listing->id)
            ->assertRedirect()
            ->assertSessionHas('dashboard.compare', []);
    }

    public function test_comparison_page_renders_only_published_saved_listings(): void
    {
        $owner = $this->verifiedUser();
        $user = $this->verifiedUser();
        $active = $this->publishedListing($owner, ['title' => 'Active Comparison Property']);
        $pending = $this->publishedListing($owner, [
            'title' => 'Hidden Comparison Property',
            'status' => 'pending',
            'published_at' => null,
        ]);

        $this->actingAs($user)
            ->withSession(['dashboard.compare' => [$active->id, $pending->id]])
            ->get('/dashboard/compare')
            ->assertOk()
            ->assertSee('Active Comparison Property')
            ->assertDontSee('Hidden Comparison Property');
    }
}
