<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDashboardFixtures;
use Tests\TestCase;

class DashboardMessagingTest extends TestCase
{
    use CreatesDashboardFixtures;
    use RefreshDatabase;

    public function test_renter_can_start_a_conversation_from_a_listing(): void
    {
        $owner = $this->verifiedUser();
        $renter = $this->verifiedUser();
        $listing = $this->publishedListing($owner);

        $this->actingAs($renter)
            ->post('/dashboard/messages/'.$listing->id.'/start', [
                'body' => 'Is this property still available?',
            ])
            ->assertRedirect();

        $conversation = Conversation::firstOrFail();

        $this->assertSame($listing->id, $conversation->listing_id);
        $this->assertSame(min($owner->id, $renter->id), $conversation->participant_one_id);
        $this->assertSame(max($owner->id, $renter->id), $conversation->participant_two_id);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $renter->id,
            'body' => 'Is this property still available?',
        ]);
    }

    public function test_owner_cannot_start_a_conversation_on_their_own_listing(): void
    {
        $owner = $this->verifiedUser();
        $listing = $this->publishedListing($owner);

        $this->actingAs($owner)
            ->post('/dashboard/messages/'.$listing->id.'/start', [
                'body' => 'Talking to myself.',
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('message');

        $this->assertSame(0, Conversation::count());
        $this->assertSame(0, Message::count());
    }

    public function test_participant_can_reply_and_an_outsider_is_forbidden(): void
    {
        $owner = $this->verifiedUser();
        $renter = $this->verifiedUser();
        $outsider = $this->verifiedUser();
        $listing = $this->publishedListing($owner);

        $conversation = Conversation::create([
            'listing_id' => $listing->id,
            'participant_one_id' => min($owner->id, $renter->id),
            'participant_two_id' => max($owner->id, $renter->id),
            'last_message_at' => now(),
        ]);

        $this->actingAs($renter)
            ->post('/dashboard/messages/'.$conversation->id, [
                'body' => 'Can we schedule a viewing?',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $renter->id,
            'body' => 'Can we schedule a viewing?',
        ]);

        $this->actingAs($outsider)
            ->get('/dashboard/messages/'.$conversation->id)
            ->assertForbidden();

        $this->actingAs($outsider)
            ->post('/dashboard/messages/'.$conversation->id, ['body' => 'Hello?'])
            ->assertForbidden();
    }

    public function test_message_index_only_lists_the_users_conversations(): void
    {
        $owner = $this->verifiedUser();
        $renter = $this->verifiedUser();
        $otherOwner = $this->verifiedUser();
        $otherRenter = $this->verifiedUser();
        $listing = $this->publishedListing($owner);
        $otherListing = $this->publishedListing($otherOwner);

        $ownConversation = Conversation::create([
            'listing_id' => $listing->id,
            'participant_one_id' => min($owner->id, $renter->id),
            'participant_two_id' => max($owner->id, $renter->id),
            'last_message_at' => now(),
        ]);
        Message::create([
            'conversation_id' => $ownConversation->id,
            'sender_id' => $renter->id,
            'body' => 'My private viewing request.',
        ]);

        $otherConversation = Conversation::create([
            'listing_id' => $otherListing->id,
            'participant_one_id' => min($otherOwner->id, $otherRenter->id),
            'participant_two_id' => max($otherOwner->id, $otherRenter->id),
            'last_message_at' => now(),
        ]);
        Message::create([
            'conversation_id' => $otherConversation->id,
            'sender_id' => $otherRenter->id,
            'body' => 'Someone elses private message.',
        ]);

        $this->actingAs($renter)
            ->get('/dashboard/messages')
            ->assertOk()
            ->assertSee('My private viewing request.')
            ->assertDontSee('Someone elses private message.');
    }

    public function test_opening_a_thread_marks_received_messages_as_read(): void
    {
        $owner = $this->verifiedUser();
        $renter = $this->verifiedUser();
        $listing = $this->publishedListing($owner);

        $conversation = Conversation::create([
            'listing_id' => $listing->id,
            'participant_one_id' => min($owner->id, $renter->id),
            'participant_two_id' => max($owner->id, $renter->id),
            'last_message_at' => now(),
        ]);

        $incoming = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $owner->id,
            'body' => 'Yes, the flat is available.',
        ]);
        $sent = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $renter->id,
            'body' => 'Great, can I visit?',
        ]);

        $this->actingAs($renter)
            ->get('/dashboard/messages/'.$conversation->id)
            ->assertOk();

        $this->assertNotNull($incoming->fresh()->read_at);
        $this->assertNull($sent->fresh()->read_at);
    }
}
