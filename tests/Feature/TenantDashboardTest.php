<?php

namespace Tests\Feature;

use App\Models\MaintenanceRequest;
use App\Models\RentalAgreement;
use App\Models\RentPayment;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class TenantDashboardTest extends TestCase
{
    use CreatesDashboardFixtures;
    use RefreshDatabase;

    public function test_tenant_dashboard_shows_active_rental_rent_and_maintenance(): void
    {
        $landlord = $this->verifiedUser();
        $tenant = $this->verifiedUser();
        $listing = $this->publishedListing($landlord, ['title' => 'Tenant Home Property']);

        $agreement = RentalAgreement::create([
            'listing_id' => $listing->id,
            'tenant_id' => $tenant->id,
            'landlord_id' => $landlord->id,
            'status' => 'active',
            'monthly_rent' => 20000,
            'security_deposit' => 40000,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonths(11)->toDateString(),
            'terms' => 'Standard lease terms.',
        ]);

        RentPayment::create([
            'rental_agreement_id' => $agreement->id,
            'tenant_id' => $tenant->id,
            'landlord_id' => $landlord->id,
            'amount' => 20000,
            'status' => 'pending',
            'due_date' => now()->addDays(5)->toDateString(),
        ]);

        $tenantProfile = Tenant::create([
            'user_id' => $tenant->id,
            'tenant_code' => 'TENANT-'.uniqid(),
        ]);

        MaintenanceRequest::create([
            'tenant_id' => $tenantProfile->id,
            'title' => 'Leaking kitchen tap',
            'description' => 'The kitchen tap needs a new washer.',
            'priority' => 'medium',
            'status' => 'pending',
        ]);

        $this->actingAs($tenant)
            ->get('/dashboard/rental')
            ->assertOk()
            ->assertSee('My Rental')
            ->assertSee('Tenant Home Property')
            ->assertSee('20,000')
            ->assertSee('Leaking kitchen tap')
            ->assertSee('Upcoming Rent')
            ->assertSee('Maintenance Requests');
    }

    public function test_tenant_dashboard_does_not_expose_another_tenants_rental(): void
    {
        $landlord = $this->verifiedUser();
        $tenant = $this->verifiedUser();
        $otherTenant = $this->verifiedUser();
        $listing = $this->publishedListing($landlord, ['title' => 'Private Tenancy Property']);

        $otherAgreement = RentalAgreement::create([
            'listing_id' => $listing->id,
            'tenant_id' => $otherTenant->id,
            'landlord_id' => $landlord->id,
            'status' => 'active',
            'monthly_rent' => 31000,
            'security_deposit' => 62000,
            'start_date' => now()->subMonth()->toDateString(),
            'end_date' => now()->addMonths(11)->toDateString(),
        ]);

        RentPayment::create([
            'rental_agreement_id' => $otherAgreement->id,
            'tenant_id' => $otherTenant->id,
            'landlord_id' => $landlord->id,
            'amount' => 31000,
            'status' => 'pending',
            'due_date' => now()->addDays(5)->toDateString(),
        ]);

        $this->actingAs($tenant)
            ->get('/dashboard/rental')
            ->assertOk()
            ->assertDontSee('Private Tenancy Property')
            ->assertDontSee('31,000');
    }

    public function test_tenant_dashboard_shows_empty_states_without_a_tenancy(): void
    {
        $tenant = $this->verifiedUser();

        $this->actingAs($tenant)
            ->get('/dashboard/rental')
            ->assertOk()
            ->assertSee('No active rental')
            ->assertSee('No upcoming rent payments')
            ->assertSee('No maintenance requests');
    }
}
