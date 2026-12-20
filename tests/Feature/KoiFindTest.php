<?php

namespace Tests\Feature;

use App\Models\KoifindCandidate;
use App\Models\KoifindRequest;
use App\Models\KoifindShortlist;
use App\Models\PropertyType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class KoiFindTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

    private function makePropertyType(): PropertyType
    {
        return PropertyType::create([
            'name' => 'Apartment',
            'name_bn' => 'Apartment',
            'slug' => 'apartment-'.uniqid(),
            'icon' => 'apartment',
        ]);
    }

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
        ], $overrides));
    }

    public function test_guest_is_redirected_from_koifind_pages(): void
    {
        $this->get(route('dashboard.koifind.index'))->assertRedirect(route('login'));
    }

    public function test_user_can_create_a_koifind_request(): void
    {
        $user = $this->verifiedUser();
        $type = $this->makePropertyType();

        $response = $this->actingAs($user)->post(route('dashboard.koifind.store'), [
            'title' => '2BR apartment in Dhanmondi under 20k',
            'property_type_id' => $type->id,
            'listing_type' => 'rent',
            'budget_min' => 10000,
            'budget_max' => 20000,
            'bedrooms' => 2,
            'preferred_area' => 'Dhanmondi',
            'preferred_date' => now()->addDays(14)->toDateString(),
            'description' => 'Need gas line and parking.',
        ]);

        $request = KoifindRequest::firstOrFail();

        $response->assertRedirect(route('dashboard.koifind.show', $request));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('koifind_requests', [
            'id' => $request->id,
            'user_id' => $user->id,
            'status' => KoifindRequest::STATUS_PENDING,
            'budget_min' => 10000,
            'budget_max' => 20000,
            'preferred_area' => 'Dhanmondi',
            'notes' => 'Need gas line and parking.',
        ]);

        $this->assertSame('2BR apartment in Dhanmondi under 20k', $request->title);
        $this->assertSame('rent', $request->listing_type);
        $this->assertSame(2, $request->bedrooms);
        $this->assertSame($type->id, $request->criteria['property_type_id']);
        $this->assertNotNull($request->preferred_date);
    }

    public function test_budget_max_rule_only_applies_when_budget_min_is_provided(): void
    {
        $user = $this->verifiedUser();

        $response = $this->actingAs($user)->post(route('dashboard.koifind.store'), [
            'title' => 'Any rent in Mirpur',
            'listing_type' => 'rent',
            'budget_max' => 15000,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseCount('koifind_requests', 1);
        $this->assertSame('15000.00', KoifindRequest::firstOrFail()->budget_max);
    }

    public function test_store_validates_required_fields_and_budget_range(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)
            ->post(route('dashboard.koifind.store'), [])
            ->assertSessionHasErrors(['title', 'listing_type']);

        $this->actingAs($user)
            ->post(route('dashboard.koifind.store'), [
                'title' => 'Bad budget range',
                'listing_type' => 'rent',
                'budget_min' => 20000,
                'budget_max' => 10000,
            ])
            ->assertSessionHasErrors(['budget_max']);

        $this->actingAs($user)
            ->post(route('dashboard.koifind.store'), [
                'title' => 'Past date',
                'listing_type' => 'rent',
                'preferred_date' => now()->subDay()->toDateString(),
            ])
            ->assertSessionHasErrors(['preferred_date']);

        $this->assertDatabaseCount('koifind_requests', 0);
    }

    public function test_index_only_lists_the_authenticated_users_requests(): void
    {
        $user = $this->verifiedUser();
        $other = $this->verifiedUser();

        $own = $this->makeRequest($user->id, [
            'criteria' => ['title' => 'My Own Search', 'listing_type' => 'rent'],
        ]);
        $this->makeRequest($other->id, [
            'criteria' => ['title' => 'Someone Elses Search', 'listing_type' => 'sale'],
        ]);

        $response = $this->actingAs($user)->get(route('dashboard.koifind.index'));

        $response->assertOk();
        $response->assertSee('My Own Search');
        $response->assertDontSee('Someone Elses Search');
        $response->assertSee(route('dashboard.koifind.show', $own), false);
    }

    public function test_user_can_view_own_request_with_candidates(): void
    {
        $user = $this->verifiedUser();
        $owner = $this->verifiedUser();
        $listing = $this->publishedListing($owner);

        $koifind = $this->makeRequest($user->id);

        KoifindCandidate::create([
            'koifind_request_id' => $koifind->id,
            'listing_id' => $listing->id,
            'description' => 'Spacious 2BR near lake',
            'price' => 18000,
            'address' => 'House 12, Road 5',
            'lat' => 23.74610000,
            'lng' => 90.37600000,
            'images' => ['candidates/one.jpg'],
            'status' => KoifindCandidate::STATUS_SHORTLISTED,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard.koifind.show', $koifind));

        $response->assertOk();
        $response->assertSee('2BR in Dhanmondi');
        $response->assertSee('Spacious 2BR near lake');
        $response->assertSee('House 12, Road 5');
        $response->assertSee('18,000');
        $response->assertSee('Shortlisted');
        $response->assertSee('View listing');
    }

    public function test_user_cannot_view_another_users_request(): void
    {
        $user = $this->verifiedUser();
        $other = $this->verifiedUser();
        $koifind = $this->makeRequest($other->id);

        $this->actingAs($user)
            ->get(route('dashboard.koifind.show', $koifind))
            ->assertForbidden();
    }

    public function test_request_scopes_filter_by_status(): void
    {
        $user = $this->verifiedUser();

        $pending = $this->makeRequest($user->id);
        $completed = $this->makeRequest($user->id, ['status' => KoifindRequest::STATUS_COMPLETED]);
        $cancelled = $this->makeRequest($user->id, ['status' => KoifindRequest::STATUS_CANCELLED]);

        $this->assertSame([$pending->id], KoifindRequest::pending()->pluck('id')->all());
        $this->assertSame([$pending->id], KoifindRequest::active()->pluck('id')->all());
        $this->assertSame([$completed->id], KoifindRequest::completed()->pluck('id')->all());
        $this->assertSame([$cancelled->id], KoifindRequest::cancelled()->pluck('id')->all());
    }

    public function test_shortlist_can_be_created_for_a_request(): void
    {
        $user = $this->verifiedUser();
        $koifind = $this->makeRequest($user->id);

        $shortlist = KoifindShortlist::create([
            'koifind_request_id' => $koifind->id,
            'user_id' => $user->id,
            'name' => 'Family shortlist',
            'notes' => 'Near school and hospital',
        ]);

        $this->assertDatabaseHas('koifind_shortlists', [
            'id' => $shortlist->id,
            'koifind_request_id' => $koifind->id,
            'user_id' => $user->id,
            'name' => 'Family shortlist',
        ]);
        $this->assertSame('Family shortlist', $koifind->fresh()->shortlists->first()->name);
    }

    public function test_user_dashboard_sidebar_lists_koifind(): void
    {
        $user = $this->verifiedUser();

        $this->actingAs($user)
            ->get(route('dashboard.profile.edit'))
            ->assertOk()
            ->assertSee('KoiFind')
            ->assertSee(route('dashboard.koifind.index'), false);
    }

    public function test_admin_dashboard_shows_koifind_requests(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->verifiedUser();

        $this->makeRequest($user->id, [
            'criteria' => ['title' => 'Admin Visible KoiFind', 'listing_type' => 'rent'],
            'status' => KoifindRequest::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('KoiFind Requests')
            ->assertSee('Admin Visible KoiFind')
            ->assertSee(route('admin.koifind.index'), false);
    }

    public function test_admin_can_browse_and_filter_koifind_requests(): void
    {
        $admin = $this->makeAdmin();
        $alice = $this->verifiedUser(['name' => 'Alice Seeker']);
        $bob = $this->verifiedUser(['name' => 'Bob Seeker']);

        $this->makeRequest($alice->id, [
            'criteria' => ['title' => 'Dhanmondi Family Flat', 'listing_type' => 'rent'],
            'status' => KoifindRequest::STATUS_PENDING,
            'preferred_area' => 'Dhanmondi',
        ]);
        $this->makeRequest($bob->id, [
            'criteria' => ['title' => 'Uttara Office Space', 'listing_type' => 'rent'],
            'status' => KoifindRequest::STATUS_COMPLETED,
            'preferred_area' => 'Uttara',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.koifind.index'))
            ->assertOk()
            ->assertSee('Dhanmondi Family Flat')
            ->assertSee('Uttara Office Space')
            ->assertSee('Alice Seeker')
            ->assertSee('Bob Seeker');

        $this->actingAs($admin)
            ->get(route('admin.koifind.index', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('Uttara Office Space')
            ->assertDontSee('Dhanmondi Family Flat');

        $this->actingAs($admin)
            ->get(route('admin.koifind.index', ['q' => 'Uttara']))
            ->assertOk()
            ->assertSee('Uttara Office Space')
            ->assertDontSee('Dhanmondi Family Flat');
    }

    public function test_admin_can_view_koifind_request_detail(): void
    {
        $admin = $this->makeAdmin();
        $user = $this->verifiedUser(['name' => 'Detail Seeker']);
        $owner = $this->verifiedUser();
        $listing = $this->publishedListing($owner);

        $koifind = $this->makeRequest($user->id, [
            'criteria' => ['title' => 'Detail KoiFind', 'listing_type' => 'rent', 'bedrooms' => 3],
            'notes' => 'Need parking',
        ]);

        KoifindCandidate::create([
            'koifind_request_id' => $koifind->id,
            'listing_id' => $listing->id,
            'description' => 'Lake view flat',
            'price' => 21000,
            'address' => 'Road 7',
            'status' => KoifindCandidate::STATUS_SHORTLISTED,
        ]);

        KoifindShortlist::create([
            'koifind_request_id' => $koifind->id,
            'user_id' => $user->id,
            'name' => 'Top picks',
            'notes' => 'Close to office',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.koifind.show', $koifind))
            ->assertOk()
            ->assertSee('Detail KoiFind')
            ->assertSee('Detail Seeker')
            ->assertSee('Need parking')
            ->assertSee('Lake view flat')
            ->assertSee('Road 7')
            ->assertSee('Top picks')
            ->assertSee('21,000');
    }

    public function test_non_admin_cannot_access_koifind_management(): void
    {
        $user = $this->verifiedUser();
        $koifind = $this->makeRequest($user->id);

        $this->actingAs($user)->get(route('admin.koifind.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.koifind.show', $koifind))->assertForbidden();
    }

    public function test_guest_is_redirected_from_admin_koifind(): void
    {
        $this->get(route('admin.koifind.index'))->assertRedirect(route('login'));
    }
}
