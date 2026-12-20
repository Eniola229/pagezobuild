<?php

namespace App\Console\Commands;

use App\Mail\StorefrontMail;
use App\Models\Booking;
use App\Services\Sites\BookingSlots;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/** Booking reminders: an email a day before, and one an hour before. Runs hourly on cron. */
class SendBookingReminders extends Command
{
    protected $signature = 'pagezo:booking-reminders';

    protected $description = 'Send booking reminder emails (a day before, then an hour before)';

    public function handle(): int
    {
        $this->remind(
            Booking::query()
                ->where('status', 'confirmed')->where('reminded_1', false)
                ->whereBetween('start_at', [now()->addHours(23), now()->addHours(25)]),
            'reminded_1',
            'Tomorrow: your appointment'
        );

        $this->remind(
            Booking::query()
                ->where('status', 'confirmed')->where('reminded_2', false)
                ->whereBetween('start_at', [now()->addMinutes(55), now()->addMinutes(65)]),
            'reminded_2',
            'Starting soon: your appointment'
        );

        return self::SUCCESS;
    }

    private function remind($query, string $flag, string $subject): void
    {
        $query->with(['site.user', 'service'])->chunkById(100, function ($bookings) use ($flag, $subject) {
            foreach ($bookings as $booking) {
                $tz = BookingSlots::rules($booking->site)['tz'];
                $when = $booking->start_at->timezone($tz)->format('D d M, H:i');
                $lines = $booking->service->name.' at '.$booking->site->name."\n".$when;

                try {
                    Mail::to($booking->customer_email)->queue(new StorefrontMail($subject, 'A friendly reminder about your booking:', $lines));
                    $booking->forceFill([$flag => true])->save();
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });

        $this->line("Reminders ({$flag}) done.");
    }
}
