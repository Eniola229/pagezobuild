<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Mail\BillingNotice;
use App\Models\ContactMessage;
use App\Services\Tracking\TrackingManager;
use App\Support\Brand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function show()
    {
        return view('site.contact', ['title' => 'Contact', 'description' => 'Write to the '.Brand::name().' team.', 'c' => require resource_path('content/marketing.php')]);
    }

    public function store(Request $request, TrackingManager $tracking)
    {
        // Honeypot: real people leave this empty.
        if ($request->filled('website')) {
            return redirect()->route('contact')->with('status', 'Thanks. We got your message.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email:rfc', 'max:190'],
            'subject' => ['nullable', 'string', 'max:190'], 'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $msg = ContactMessage::create($data + ['ip' => $request->ip()]);

        if ($to = Brand::supportEmail() ?: \App\Models\Setting::get('legal.contact_email')) {
            Mail::to($to)->queue(new BillingNotice('New message: '.($msg->subject ?: 'Contact form'), 'New contact message', [
                "From: {$msg->name} <{$msg->email}>", $msg->message,
            ]));
        }

        $tracking->track('lead', null, ['browser' => true]);

        return redirect()->route('contact')->with('status', 'Thanks. We got your message and will reply by email.');
    }
}
