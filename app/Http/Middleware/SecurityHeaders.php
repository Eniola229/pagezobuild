<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        // Only the demo recorder may use the microphone.
        $mic = $request->routeIs('*studio.recorder') ? '(self)' : '()';
        $response->headers->set('Permissions-Policy', 'camera=(), microphone='.$mic.', geolocation=()');

        if (config('pagezo.scheme') === 'https') {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Seller sites load their base stylesheet and local fonts from the primary
        // domain (their own host is 'self'), so that origin joins style and font src.
        $assets = config('pagezo.scheme').'://'.config('pagezo.primary_domain');

        // Where a form may submit or redirect to. Live and test (sandbox) hosts for every gateway.
        $formActions = [
            "'self'",

            // Paystack: test and live share these hosts (keys decide the mode)
            'https://checkout.paystack.com',

            // Flutterwave: v3 test and live share these hosts
            'https://api.flutterwave.com',
            'https://checkout.flutterwave.com',
            // Flutterwave v4 sandbox
            'https://developersandbox-api.flutterwave.com',

            // Stripe: test and live share this host
            'https://checkout.stripe.com',

            // PayPal
            'https://www.paypal.com',
            'https://www.sandbox.paypal.com',

            // Monnify
            'https://checkout.monnify.com',
            'https://sdk.monnify.com',               // live checkout (verify)
            'https://sandbox.sdk.monnify.com',       // sandbox checkout
            'https://api.monnify.com',               // live API
            'https://sandbox.monnify.com',           // sandbox API

            // Bachs
            'https://checkout.bachs.io',             // live checkout
            'https://sandbox-checkout.bachs.io',     // sandbox checkout
            'https://api.bachs.io',                  // live API
            'https://sandbox-api.bachs.io',          // sandbox API
        ];

        $response->headers->set('Content-Security-Policy', implode('; ', [
            "default-src 'self'",
            // TinyMCE loads from cdn.tiny.cloud; the primary origin also serves
            // the storefront script (site-store.js) to seller sites.
            "script-src 'self' 'unsafe-inline' ".$assets." https://cdn.tiny.cloud https://connect.facebook.net https://analytics.tiktok.com https://static.ads-twitter.com",
            "style-src 'self' 'unsafe-inline' ".$assets." https://cdn.tiny.cloud",
            "img-src 'self' data: blob: https:",
            "media-src 'self' blob: https:",
            "font-src 'self' data: ".$assets." https://cdn.tiny.cloud",
            "connect-src 'self' https:",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            'form-action '.implode(' ', $formActions),
        ]));

        return $response;
    }
}