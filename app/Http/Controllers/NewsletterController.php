<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class NewsletterController extends Controller
{
    /** GET only asks for confirmation, because mail scanners open links. */
    public function show()
    {
        return view('newsletter.unsubscribe', ['done' => false]);
    }

    /** Handles the confirm button and the mail client's one-click unsubscribe. */
    public function unsubscribe(string $user)
    {
        User::whereKey($user)->update(['marketing_opt_in' => false]);

        return view('newsletter.unsubscribe', ['done' => true]);
    }

    /** The signed-in user's own on/off switch. */
    public function preference(Request $request)
    {
        $data = $request->validate(['marketing_opt_in' => ['required', 'boolean']]);
        $request->user()->update(['marketing_opt_in' => (bool) $data['marketing_opt_in']]);

        return back()->with('status', 'Email preference saved.');
    }
}
