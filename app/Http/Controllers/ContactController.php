<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\ContactMessage;
use App\Notifications\ContactMessageReceivedNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class ContactController extends Controller
{
    public function show()
    {
        return view('pages.contact');
    }

    public function store(ContactRequest $request)
    {
        $validated = $request->validated();

        $contactMessage = ContactMessage::create([
            ...$validated,
            'status' => 'new',
            'ip_address' => $request->ip(),
        ]);

        $adminEmail = setting('contact_email', config('mail.from.address'));

        if ($adminEmail) {
            try {
                Notification::route('mail', $adminEmail)
                    ->notify(new ContactMessageReceivedNotification($contactMessage));
            } catch (\Throwable $e) {
                Log::warning('Contact form notification failed.', [
                    'contact_message_id' => $contactMessage->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return back()->with('success', 'Thank you for your message! We will get back to you within 24 hours.');
    }
}
