<?php

namespace App\Console\Commands;

use App\Mail\StorefrontMail;
use App\Models\Donation;
use App\Support\SiteMoney;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/** Donors who ticked "remind me each month" get one friendly email a month with a link back to the site. */
class SendDonationReminders extends Command
{
    protected $signature = 'pagezo:donation-reminders';

    protected $description = 'Monthly "give again" reminder emails for donors who asked for them';

    public function handle(): int
    {
        $sent = 0;
        Donation::query()->with('site')
            ->where('status', 'paid')->where('frequency', 'monthly')->whereNotNull('donor_email')
            ->where('paid_at', '<=', now()->subDays(30))
            ->where(fn ($q) => $q->whereNull('last_reminded_at')->orWhere('last_reminded_at', '<=', now()->subDays(30)))
            ->limit(500)->get()
            ->each(function (Donation $d) use (&$sent) {
                $site = $d->site;
                if (! $site) {
                    return;
                }
                Mail::to($d->donor_email)->queue(new StorefrontMail(
                    'A monthly reminder from '.$site->name,
                    'Thank you for supporting us. You asked us to remind you each month.',
                    'Your last gift was '.SiteMoney::format($d->amount_minor, $d->currency).'. If you would like to give again, you can do it in a minute. To stop these reminders, just reply to this email.',
                    $site->publicUrl(), 'Give again'
                ));
                $d->forceFill(['last_reminded_at' => now()])->save();
                $sent++;
            });

        $this->info("Sent {$sent} reminder(s).");

        return self::SUCCESS;
    }
}
