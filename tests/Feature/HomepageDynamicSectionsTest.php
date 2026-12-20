<?php

namespace Tests\Feature;

use App\Models\JobOpening;
use App\Models\PropertyType;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class HomepageDynamicSectionsTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

    public function test_homepage_shows_new_sections_job_feed_and_category_listings(): void
    {
        $owner = $this->verifiedUser();
        $listing = $this->publishedListing($owner);
        $apartment = PropertyType::create(['name' => 'Apartment', 'name_bn' => 'Apartment', 'slug' => 'apartment']);
        $listing->update(['property_type_id' => $apartment->id]);
        $listing->area->update(['property_count' => 5]);

        DB::table('koifind_requests')->insert([
            'user_id' => $owner->id,
            'status' => 'pending',
            'criteria' => json_encode(['bedrooms' => 3, 'type' => 'family']),
            'budget_max' => 25000,
            'preferred_date' => now()->addMonth()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Our Services')
            ->assertSee('Search Property')
            ->assertSee('Post Your Property')
            ->assertSee('Order Home')
            ->assertSee('Earn with Us')
            ->assertSee("Can't Find Your Desired Home?", false)
            ->assertSee('Job Feed')
            ->assertSee('3 Room For Family')
            ->assertSee('Recently Published Properties')
            ->assertSee('Family Homes')
            ->assertSee($listing->title)
            ->assertSee('Most popular places')
            ->assertSee('Gulshan 1, Gulshan')
            ->assertSee('A Decade of Excellence in Real Estate')
            ->assertSee('Years of Market Experience')
            ->assertSee('Registered & Verified Users')
            ->assertSee('Verified Property Listings')
            ->assertSee('Popular page');
    }

    public function test_homepage_testimonials_are_dynamic_and_auto_scrolling(): void
    {
        Testimonial::create(['name' => 'Visible Person', 'role' => 'Tenant', 'rating' => 5, 'text' => 'Visible feedback text.', 'is_published' => true]);
        Testimonial::create(['name' => 'Hidden Person', 'role' => 'Tenant', 'rating' => 5, 'text' => 'Hidden feedback text.', 'is_published' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Visible Person')
            ->assertSee('Visible feedback text.')
            ->assertSee('testimonial-track')
            ->assertDontSee('Hidden Person');
    }

    public function test_admin_can_manage_testimonials_and_permission_is_required(): void
    {
        $admin = $this->makeAdminWithPermission('manage testimonials');

        $this->actingAs($admin)->post('/admin/testimonials', [
            'name' => 'Managed Person',
            'role' => 'Landlord',
            'rating' => 4,
            'text' => 'Managed feedback.',
            'is_published' => 1,
        ])->assertRedirect(route('admin.testimonials.index'));

        $this->assertDatabaseHas('testimonials', ['name' => 'Managed Person']);
    }

    public function test_admin_without_testimonial_permission_is_forbidden(): void
    {
        $this->actingAs($this->makeAdmin())->get('/admin/testimonials')->assertForbidden();
    }

    public function test_careers_admin_management_public_listing_and_apply(): void
    {
        $admin = $this->makeAdminWithPermission('manage careers');

        $this->actingAs($admin)->post('/admin/careers', [
            'title' => 'Support Agent',
            'department' => 'Support',
            'location' => 'Dhaka',
            'type' => 'Full-time',
            'description' => 'Help customers daily.',
            'is_published' => 1,
        ])->assertRedirect(route('admin.careers.index'));

        $opening = JobOpening::where('slug', 'support-agent')->sole();

        $this->get('/careers')->assertOk()->assertSee('Support Agent');

        $this->post('/careers/'.$opening->slug.'/apply', [
            'name' => 'Applicant One',
            'email' => 'applicant@example.com',
            'phone' => '01712345678',
            'cover_letter' => 'I would love to join.',
        ])->assertRedirect();

        $this->assertDatabaseHas('job_applications', ['email' => 'applicant@example.com', 'status' => 'pending']);
    }

    public function test_admin_without_career_permission_is_forbidden(): void
    {
        $this->actingAs($this->makeAdmin())->get('/admin/careers')->assertForbidden();
    }
}
