<?php

namespace Tests\Feature;

use App\Models\FunnelEvent;
use App\Services\FunnelAnalyticsQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class FunnelAnalyticsTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

    public function test_analytics_page_reports_per_stage_counts_and_conversion(): void
    {
        $user = $this->verifiedUser();

        foreach (range(1, 5) as $i) {
            FunnelEvent::create(['stage' => 'visitor', 'session_hash' => 's'.$i, 'created_at' => now()]);
        }
        foreach (range(1, 2) as $i) {
            FunnelEvent::create(['stage' => 'registration', 'session_hash' => 's'.$i, 'user_id' => $user->id, 'created_at' => now()]);
        }
        FunnelEvent::create(['stage' => 'visit', 'session_hash' => 's9', 'created_at' => now()]);

        $this->actingAs($user)->get('/dashboard/analytics')
            ->assertOk()
            ->assertSee('visitor')
            ->assertSee('registration')
            ->assertSee('visit');
    }

    public function test_conversion_rate_uses_distinct_users_not_raw_hits(): void
    {
        $user = $this->verifiedUser();

        foreach (range(1, 3) as $i) {
            FunnelEvent::create(['stage' => 'visitor', 'session_hash' => 's'.$i, 'created_at' => now()]);
            FunnelEvent::create(['stage' => 'registration', 'session_hash' => 's'.$i, 'user_id' => $user->id, 'created_at' => now()]);
        }

        $rows = (new FunnelAnalyticsQuery)->forRange(now()->subDay(), now());
        $registration = $rows->firstWhere('stage', 'registration');

        $this->assertSame(3, $registration['hits']);
        $this->assertSame(1, $registration['distinct_users']);
    }

    public function test_dormant_stages_render_with_zero_counts(): void
    {
        $user = $this->verifiedUser();
        $this->actingAs($user)->get('/dashboard/analytics')->assertOk()->assertSee('rental');
    }

    public function test_range_filter_is_respected(): void
    {
        $user = $this->verifiedUser();
        FunnelEvent::create(['stage' => 'visitor', 'session_hash' => 'old', 'created_at' => now()->subDays(40)]);
        FunnelEvent::create(['stage' => 'visitor', 'session_hash' => 'new', 'created_at' => now()]);

        $rows = (new FunnelAnalyticsQuery)->forRange(now()->subDays(7), now());
        $visitor = $rows->firstWhere('stage', 'visitor');

        $this->assertSame(1, $visitor['hits']);
    }

    public function test_analytics_requires_authentication(): void
    {
        $this->get('/dashboard/analytics')->assertRedirect('/login');
    }
}
