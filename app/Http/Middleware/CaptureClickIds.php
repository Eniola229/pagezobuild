<?php

namespace App\Http\Middleware;

use App\Support\Consent;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/** Keeps ad click ids (TikTok, X) for 90 days, but only after the visitor accepted marketing cookies. */
class CaptureClickIds
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('GET') && Consent::marketing($request)) {
            foreach (['ttclid' => 'pz_ttclid', 'twclid' => 'pz_twclid'] as $param => $cookie) {
                $value = $request->query($param);
                if (is_string($value) && preg_match('/^[A-Za-z0-9_\-\.]{5,200}$/', $value)) {
                    Cookie::queue($cookie, $value, 60 * 24 * 90, '/', null, $request->isSecure(), true, false, 'Lax');
                }
            }
        }

        return $next($request);
    }
}
