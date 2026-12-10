<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Verification;
use App\Models\VerificationType;
use Database\Seeders\VerificationTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class AdminVerificationTypeTest extends TestCase
{
    use CreatesDashboardFixtures;
    use RefreshDatabase;

    public function test_index_lists_types_grouped_by_kind(): void
    {
        $this->seed(VerificationTypeSeeder::class);

        $this->actingAs($this->makeAdminWithPermission('manage verification pricing'))
            ->get('/admin/verification-types')
            ->assertOk()
            ->assertSee('Owner Verified')
            ->assertSee('National ID (NID)');
    }

    public function test_granted_admin_can_change_a_price(): void
    {
        $this->seed(VerificationTypeSeeder::class);
        $owner = VerificationType::where('slug', 'owner')->sole();

        $this->actingAs($this->makeAdminWithPermission('manage verification pricing'))
            ->patch('/admin/verification-types/'.$owner->id, ['price' => 249])
            ->assertRedirect();

        $this->assertSame('249.00', $owner->fresh()->price);
    }

    public function test_admin_without_the_permission_is_denied_every_mutating_verb(): void
    {
        $this->seed(VerificationTypeSeeder::class);
        $owner = VerificationType::where('slug', 'owner')->sole();
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/admin/verification-types')->assertForbidden();
        $this->actingAs($admin)->patch('/admin/verification-types/'.$owner->id, ['price' => 1])->assertForbidden();
        $this->actingAs($admin)->patch('/admin/verification-types/'.$owner->id, ['is_active' => false])->assertForbidden();

        $this->assertSame('149.00', $owner->fresh()->price);
        $this->assertTrue($owner->fresh()->is_active);
    }

    public function test_price_change_does_not_touch_existing_verifications(): void
    {
        $this->seed(VerificationTypeSeeder::class);
        $owner = VerificationType::where('slug', 'owner')->sole();
        $verification = Verification::create([
            'user_id' => User::factory()->create()->id,
            'verification_type_id' => $owner->id,
            'status' => 'pending',
            'metadata' => ['payment_amount' => '149.00'],
        ]);

        $this->actingAs($this->makeAdminWithPermission('manage verification pricing'))
            ->patch('/admin/verification-types/'.$owner->id, ['price' => 999]);

        $this->assertSame('149.00', $verification->fresh()->metadata['payment_amount']);
    }
}
