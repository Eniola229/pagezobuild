<?php

namespace App\Services\Sites;

use App\Models\BookingService;
use App\Models\Site;
use Carbon\CarbonImmutable;

/**
 * Turns a site's availability rules into bookable slots for one service and
 * one day, then locks a chosen slot inside a DB transaction (two buyers cannot
 * take the same time).
 *
 * Rules live in site->settings['booking']:
 *   ['hours' => ['mon' => ['09:00','17:00'], ...], 'slot' => 60, 'lead' => 2,
 *    'blackouts' => ['2026-12-25'], 'tz' => 'Africa/Lagos']
 */
class BookingSlots
{
    public const DAYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat'];

    public static function rules(Site $site): array
    {
        $b = $site->setting('booking', []);

        return [
            'hours' => is_array($b['hours'] ?? null) ? $b['hours'] : self::defaultHours(),
            'slot' => max(15, (int) ($b['slot'] ?? 60)),
            'lead' => max(0, (int) ($b['lead'] ?? 2)),
            'blackouts' => is_array($b['blackouts'] ?? null) ? array_values($b['blackouts']) : [],
            'tz' => is_string($b['tz'] ?? null) && $b['tz'] !== '' ? $b['tz'] : 'Africa/Lagos',
        ];
    }

    public static function defaultHours(): array
    {
        $std = ['09:00', '17:00'];

        return ['mon' => $std, 'tue' => $std, 'wed' => $std, 'thu' => $std, 'fri' => $std, 'sat' => ['10:00', '16:00'], 'sun' => null];
    }

    /** @return string[] free start times (H:i) for $day (Y-m-d) */
    public static function forDay(Site $site, BookingService $service, string $day): array
    {
        $rules = self::rules($site);
        $tz = new \DateTimeZone($rules['tz']);

        try {
            $date = CarbonImmutable::parse($day, $tz);
        } catch (\Throwable) {
            return [];
        }

        if (in_array($date->toDateString(), $rules['blackouts'], true)) {
            return [];
        }

        $window = $rules['hours'][self::DAYS[(int) $date->format('w')]] ?? null;
        if (! is_array($window) || count($window) !== 2) {
            return []; // closed
        }

        try {
            $open = $date->setTimeFromTimeString($window[0]);
            $close = $date->setTimeFromTimeString($window[1]);
        } catch (\Throwable) {
            return [];
        }

        $step = max(15, (int) ($service->duration_minutes + $service->buffer_minutes ?: $rules['slot']));
        $earliest = CarbonImmutable::now($tz)->addHours($rules['lead']);

        $busy = \App\Models\Booking::where('site_id', $site->id)
            ->whereBetween('start_at', [$open->utc(), $close->utc()])
            ->whereNotIn('status', ['cancelled'])
            ->get(['start_at', 'end_at']);

        $slots = [];
        for ($t = $open->copy(); $t->addMinutes($service->duration_minutes)->lte($close); $t = $t->addMinutes($step)) {
            $start = $t->copy();
            $end = $start->addMinutes($service->duration_minutes);

            if ($start->lt($earliest)) {
                continue;
            }
            $clash = $busy->contains(fn ($b) => $start->lt($b->end_at) && $end->gt($b->start_at));
            if ($clash) {
                continue;
            }

            $slots[] = $start->format('H:i');
        }

        return array_values(array_unique($slots));
    }

    /** Book one slot atomically. Returns the booking, or a refusal string. */
    public static function reserve(Site $site, BookingService $service, string $day, string $time, array $customer): array
    {
        $rules = self::rules($site);
        $tz = new \DateTimeZone($rules['tz']);

        try {
            $start = CarbonImmutable::parse($day.' '.$time, $tz);
        } catch (\Throwable) {
            return ['ok' => false, 'reason' => 'That day or time does not look right.'];
        }

        $free = self::forDay($site, $service, $day);
        if (! in_array($start->format('H:i'), $free, true)) {
            return ['ok' => false, 'reason' => 'That time was just taken or is not available. Pick another.'];
        }

        return \Illuminate\Support\Facades\DB::transaction(function () use ($site, $service, $start, $customer) {
            // Re-check the clash inside the lock.
            $end = $start->addMinutes($service->duration_minutes);
            $clash = \App\Models\Booking::where('site_id', $site->id)
                ->where('start_at', '<', $end->utc())->where('end_at', '>', $start->utc())
                ->whereNotIn('status', ['cancelled'])->lockForUpdate()->exists();
            if ($clash) {
                return ['ok' => false, 'reason' => 'That time was just taken. Pick another.'];
            }

            $price = $service->price_minor;
            $deposit = $service->deposit_percent > 0 ? (int) round($price * $service->deposit_percent / 100) : $price;

            $booking = \App\Models\Booking::create([
                'site_id' => $site->id, 'service_id' => $service->id,
                'customer_name' => mb_substr((string) $customer['name'], 0, 190),
                'customer_email' => mb_substr((string) $customer['email'], 0, 190),
                'customer_phone' => mb_substr((string) ($customer['phone'] ?? ''), 0, 40),
                'start_at' => $start->utc(), 'end_at' => $end->utc(),
                'price_minor' => $price, 'deposit_minor' => $deposit,
                'notes' => mb_substr((string) ($customer['notes'] ?? ''), 0, 500),
                'status' => 'confirmed',
            ]);

            return ['ok' => true, 'booking' => $booking];
        });
    }
}
