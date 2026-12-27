<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Models\Lead;
use App\Models\Setting;
use App\Notifications\NewLeadNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;

class ContactController extends Controller
{
    public function store(ContactRequest $request): RedirectResponse
    {
        // A filled honeypot means a bot: answer as if it worked, store nothing.
        if ($request->isBot()) {
            return back();
        }

        $lead = Lead::create([
            ...$request->safe()->only(['name', 'phone', 'email', 'company', 'interest', 'contact_method', 'message']),
            'privacy_accepted_at' => now(),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
        ]);

        if ($to = Setting::get('contact', 'recipient_email')) {
            Notification::route('mail', $to)->notify(new NewLeadNotification($lead));
        }

        return back();
    }
}
