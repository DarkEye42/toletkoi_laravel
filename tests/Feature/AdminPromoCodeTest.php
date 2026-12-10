<?php

namespace Tests\Feature;

use App\Models\PromoCode;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class AdminPromoCodeTest extends TestCase
{
    use CreatesDashboardFixtures, RefreshDatabase;

    public function test_granted_admin_can_create_update_and_delete_a_promo_code(): void
    {
        $admin = $this->makeAdminWithPermission('manage promo codes');

        $this->actingAs($admin)->post('/admin/promo-codes', [
            'code' => 'WELCOME10',
            'type' => 'percent',
            'value' => 10,
            'applies_to' => ['credit_package'],
            'per_user_limit' => 1,
            'starts_at' => now()->toDateTimeString(),
            'is_active' => true,
        ])->assertRedirect();

        $promo = PromoCode::where('code', 'WELCOME10')->sole();
        $this->assertSame($admin->id, $promo->created_by);

        $this->actingAs($admin)->patch('/admin/promo-codes/'.$promo->id, ['value' => 15])->assertRedirect();
        $this->assertSame('15.00', $promo->fresh()->value);

        $this->actingAs($admin)->delete('/admin/promo-codes/'.$promo->id)->assertRedirect();
        $this->assertDatabaseMissing('promo_codes', ['id' => $promo->id]);
    }

    public function test_admin_without_the_permission_is_denied_every_mutating_verb(): void
    {
        $this->seed(RoleSeeder::class);
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get('/admin/promo-codes')->assertForbidden();
        $this->actingAs($admin)->post('/admin/promo-codes', ['code' => 'X', 'type' => 'percent', 'value' => 1])->assertForbidden();
        $this->actingAs($admin)->patch('/admin/promo-codes/1', ['value' => 2])->assertForbidden();
        $this->actingAs($admin)->delete('/admin/promo-codes/1')->assertForbidden();

        $this->assertDatabaseMissing('promo_codes', ['id' => 1]);
    }

    public function test_code_is_normalised_to_uppercase_and_unique(): void
    {
        $admin = $this->makeAdminWithPermission('manage promo codes');
        $payload = ['code' => 'SAVE20', 'type' => 'fixed', 'value' => 20, 'applies_to' => ['subscription'],
            'per_user_limit' => 1, 'starts_at' => now()->toDateTimeString(), 'is_active' => true];

        $this->actingAs($admin)->post('/admin/promo-codes', $payload);
        $this->assertSame('SAVE20', PromoCode::sole()->code);

        $this->actingAs($admin)->post('/admin/promo-codes', $payload)->assertSessionHasErrors('code');
    }

    public function test_deleting_a_promo_with_redemptions_deactivates_instead(): void
    {
        $admin = $this->makeAdminWithPermission('manage promo codes');
        $promo = PromoCode::create([
            'code' => 'USED10', 'type' => 'percent', 'value' => 10, 'applies_to' => ['credit_package'],
            'redemptions_count' => 3, 'per_user_limit' => 1, 'starts_at' => now()->subDay(),
            'is_active' => true, 'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->delete('/admin/promo-codes/'.$promo->id)->assertRedirect();

        $this->assertTrue($promo->fresh()->is_active === false);
        $this->assertSame(3, $promo->fresh()->redemptions_count);
    }
}
