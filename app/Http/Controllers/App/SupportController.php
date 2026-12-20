<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Site;
use App\Models\SupportTicket;
use App\Support\SiteMoney;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

/** The seller's support inbox: tickets from their site's contact form. */
class SupportController extends Controller
{
    use OwnsSite;

    public function index(Request $request, Site $site)
    {
        $this->own($request, $site);

        $status = (string) $request->query('status', 'open');

        return view('app.sites.support.index', [
            'site' => $site,
            'tickets' => $site->hasMany(SupportTicket::class)
                ->when(in_array($status, ['open', 'answered', 'closed'], true), fn ($q) => $q->where('status', $status))
                ->latest()->paginate(30)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(Request $request, Site $site, SupportTicket $ticket)
    {
        $this->own($request, $site);
        $this->belongs($site, $ticket);
        $ticket->load('replies');

        return view('app.sites.support.show', ['site' => $site, 'ticket' => $ticket]);
    }

    public function reply(Request $request, Site $site, SupportTicket $ticket)
    {
        $this->own($request, $site);
        $this->belongs($site, $ticket);

        $data = $request->validate(['body' => ['required', 'string', 'max:5000']]);

        $ticket->replies()->create([
            'author_name' => Auth::user()->name, 'by_seller' => true, 'body' => $data['body'],
        ]);
        $ticket->forceFill(['status' => 'answered', 'last_reply_at' => now()])->save();

        Mail::to($ticket->email)->queue(new \App\Mail\StorefrontMail(
            'Re: '.$ticket->subject.' - '.$site->name,
            'The shop replied to your message:',
            $data['body'],
            null, null
        ));

        return redirect()->route('app.sites.support.show', [$site, $ticket])->with('status', 'Reply sent.');
    }

    public function close(Request $request, Site $site, SupportTicket $ticket)
    {
        $this->own($request, $site);
        $this->belongs($site, $ticket);

        $ticket->forceFill(['status' => $ticket->status === 'closed' ? 'answered' : 'closed'])->save();

        return back()->with('status', $ticket->status === 'closed' ? 'Ticket closed.' : 'Ticket reopened.');
    }
}
