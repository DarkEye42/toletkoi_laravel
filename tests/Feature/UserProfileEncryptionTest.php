<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserProfileEncryptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_nid_number_is_encrypted_at_rest(): void
    {
        $user = User::factory()->create();

        $profile = UserProfile::create([
            'user_id' => $user->id,
            'nid_number' => '1234567890',
        ]);

        $raw = DB::table('user_profiles')->where('id', $profile->id)->value('nid_number');

        $this->assertNotSame('1234567890', $raw);
        $this->assertSame('1234567890', Crypt::decryptString($raw));
        $this->assertSame('1234567890', $profile->fresh()->nid_number);
    }

    public function test_legacy_plaintext_nid_still_readable(): void
    {
        $user = User::factory()->create();

        $profile = UserProfile::create([
            'user_id' => $user->id,
            'nid_number' => '1111111111',
        ]);

        DB::table('user_profiles')->where('id', $profile->id)->update(['nid_number' => 'PLAIN-LEGACY-1']);

        $this->assertSame('PLAIN-LEGACY-1', UserProfile::find($profile->id)->nid_number);
    }

    public function test_empty_nid_stored_as_null(): void
    {
        $user = User::factory()->create();

        $profile = UserProfile::create([
            'user_id' => $user->id,
            'nid_number' => '',
        ]);

        $this->assertNull(DB::table('user_profiles')->where('id', $profile->id)->value('nid_number'));
        $this->assertNull($profile->fresh()->nid_number);
    }
}
