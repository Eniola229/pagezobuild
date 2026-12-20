<?php

/**
 * How often people are nudged. The scheduler runs pagezo:notify every 30 minutes, and each run sends a person
 * at most ONE notification (in the bell, by email and to the browser at the same time), always about a different thing
 * from the last few. These limits keep it from becoming spam, which would get your sending domain blocked.
 * Want it faster? Lower NOTIFY_MIN_GAP_MINUTES (30 = every run).
 */
return [
    // Least time between two notifications to the same person (bell + browser).
    'min_gap_minutes' => (int) env('NOTIFY_MIN_GAP_MINUTES', 120),
    // Least time between two EMAILS to the same person.
    'email_gap_hours' => (int) env('NOTIFY_EMAIL_GAP_HOURS', 12),
    // Hard cap per person per day.
    'max_per_day' => (int) env('NOTIFY_MAX_PER_DAY', 6),
    // Quiet hours in the person's own timezone: nothing is sent between these hours.
    'quiet_from' => (int) env('NOTIFY_QUIET_FROM', 22),
    'quiet_to' => (int) env('NOTIFY_QUIET_TO', 7),
    // The same type is not repeated within this many notifications.
    'rotation' => 4,
    // Same topic about the same thing is not sent again for this many days.
    'repeat_days' => 3,
    // Browser push (needs: composer require minishlink/web-push, then php artisan pagezo:vapid).
    'vapid_public' => env('VAPID_PUBLIC_KEY'),
    'vapid_private' => env('VAPID_PRIVATE_KEY'),
    'vapid_subject' => env('VAPID_SUBJECT', 'mailto:'.env('MAIL_FROM_ADDRESS', 'hello@example.com')),
];
