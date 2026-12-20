<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Listing;
use App\Services\CreditService;
use App\Services\FunnelRecorder;
use App\Services\KoifindWorkflowService;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    /**
     * List the authenticated user's conversations.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $conversations = Conversation::query()
            ->forUser($user)
            ->with(['listing.primaryImage', 'userOne', 'userTwo', 'latestMessage'])
            ->withCount([
                'messages as unread_count' => fn ($query) => $query
                    ->where('sender_id', '!=', $user->id)
                    ->whereNull('read_at'),
            ])
            ->orderByDesc('last_message_at')
            ->paginate(15);

        return view('dashboard.messages.index', compact('conversations'));
    }

    /**
     * Start a conversation with a listing owner.
     */
    public function start(Request $request, Listing $listing)
    {
        $user = $request->user();

        if ($listing->user_id === $user->id) {
            return back()->withErrors([
                'message' => 'You cannot message yourself about your own listing.',
            ]);
        }

        if (! $listing->isPublished()) {
            abort(404);
        }

        $koifindRestriction = app(KoifindWorkflowService::class)->restrictedRequestForListing($listing, $user);

        if ($koifindRestriction !== null && ! app(CreditService::class)->hasUnlocked($user, $listing)) {
            return back()->withErrors([
                'message' => KoifindWorkflowService::CONTACT_RESTRICTION_MESSAGE,
            ]);
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $participants = [$user->id, $listing->user_id];
        sort($participants);

        $conversation = Conversation::firstOrCreate(
            [
                'listing_id' => $listing->id,
                'participant_one_id' => $participants[0],
                'participant_two_id' => $participants[1],
            ],
            ['last_message_at' => now()]
        );

        $conversation->messages()->create([
            'sender_id' => $user->id,
            'body' => $validated['body'],
        ]);

        app(FunnelRecorder::class)->record('contact_attempt', [
            'listing_id' => $listing->id,
            'metadata' => ['conversation_id' => $conversation->id],
        ]);

        $conversation->update(['last_message_at' => now()]);

        return redirect()
            ->route('dashboard.messages.show', $conversation)
            ->with('success', 'Message sent.');
    }

    /**
     * Show a conversation thread and mark received messages as read.
     */
    public function show(Request $request, Conversation $conversation)
    {
        $user = $request->user();

        abort_unless($conversation->includesUser($user), 403);

        $conversation->messages()
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $conversation->load([
            'listing.primaryImage',
            'userOne',
            'userTwo',
            'messages.sender',
        ]);

        return view('dashboard.messages.show', compact('conversation'));
    }

    /**
     * Reply within a conversation.
     */
    public function store(Request $request, Conversation $conversation)
    {
        $user = $request->user();

        abort_unless($conversation->includesUser($user), 403);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $listingOwnerId = $conversation->listing?->user_id;

        $isFirstOwnerReply = $listingOwnerId !== null
            && (int) $user->id === (int) $listingOwnerId
            && ! $conversation->messages()->where('sender_id', $listingOwnerId)->exists();

        $conversation->messages()->create([
            'sender_id' => $user->id,
            'body' => $validated['body'],
        ]);

        if ($isFirstOwnerReply) {
            app(FunnelRecorder::class)->record('owner_response', [
                'listing_id' => $conversation->listing_id,
                'metadata' => ['conversation_id' => $conversation->id],
            ]);
        }

        $conversation->update(['last_message_at' => now()]);

        return redirect()
            ->route('dashboard.messages.show', $conversation)
            ->with('success', 'Reply sent.');
    }
}
