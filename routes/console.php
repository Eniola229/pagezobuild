<?php

use App\Models\Setting;
use Illuminate\Support\Facades\Schedule;

// Heartbeat: Admin > Overview shows red if this stops (the cron job is not running).
Schedule::call(fn () => Setting::set('cron.heartbeat', now()->toIso8601String()))->everyMinute()->name('heartbeat');

Schedule::command('subscriptions:remind')->dailyAt('08:00');
Schedule::command('subscriptions:reconcile')->hourly();
Schedule::command('rates:fetch')->dailyAt('01:30');
Schedule::command('pagezo:retry-failed')->everyFiveMinutes();
Schedule::command('queue:prune-failed --hours=168')->daily();
Schedule::command('pagezo:cloudflare-ips')->weekly();

// Batch B: booking reminders (a day before, then an hour before).
Schedule::command('pagezo:booking-reminders')->hourly();

// Donations: monthly reminder emails for donors who asked.
Schedule::command('pagezo:donation-reminders')->dailyAt('09:00');

// Notifications: every 30 minutes, one fresh nudge per person (bell + email + browser), within the limits in config/notifications.php.
Schedule::command('pagezo:notify')->everyThirtyMinutes()->withoutOverlapping();
