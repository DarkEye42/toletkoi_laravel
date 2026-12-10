<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\District;
use App\Models\Division;
use App\Models\FunnelEvent;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class ProfileCompletionTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

    public function test_profile_completion_fires_exactly_once(): void
    {
        $user = $this->verifiedUser();
        UserProfile::create(['user_id' => $user->id]);

        $division = Division::create(['name' => 'Dhaka', 'name_bn' => 'Dhaka', 'slug' => 'dhaka-x']);
        $district = District::create(['name' => 'Gulshan', 'name_bn' => 'Gulshan', 'slug' => 'gulshan-x', 'division_id' => $division->id]);
        $area = Area::create(['name' => 'Gulshan 1', 'name_bn' => 'Gulshan 1', 'slug' => 'gulshan-1-x', 'district_id' => $district->id]);

        $payload = [
            'name' => 'Complete User',
            'phone' => '01712345678',
            'division_id' => $division->id,
            'district_id' => $district->id,
            'area_id' => $area->id,
        ];

        $this->actingAs($user)->put('/dashboard/profile', $payload)->assertRedirect();

        $this->assertNotNull($user->fresh()->profile_completed_at);
        $this->assertSame(1, FunnelEvent::where('stage', 'profile_completion')->where('user_id', $user->id)->count());

        $this->actingAs($user->fresh())->put('/dashboard/profile', array_merge($payload, [
            'name' => 'Complete User Renamed',
        ]));

        $this->assertSame(1, FunnelEvent::where('stage', 'profile_completion')->where('user_id', $user->id)->count());
    }

    public function test_incomplete_profile_does_not_fire(): void
    {
        $user = $this->verifiedUser();
        UserProfile::create(['user_id' => $user->id]);

        $this->actingAs($user)->put('/dashboard/profile', ['name' => 'Partial', 'phone' => '01712345678']);

        $this->assertNull($user->fresh()->profile_completed_at);
        $this->assertSame(0, FunnelEvent::where('stage', 'profile_completion')->count());
    }
}
