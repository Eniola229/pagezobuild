<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsurePlanChosen
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (! $user || $user->plan_chosen_at) {
            return $next($request);
        }

        // Pages a user without a plan must still reach.
        if ($request->routeIs('app.plans.*', 'app.billing*', 'app.profile*', 'app.support*')) {
            return $next($request);
        }

        // Let admins impersonate without being bounced.
        // Replace this key with the one your ImpersonationController really sets.
        if ($request->session()->has('impersonator_admin_id')) {
            return $next($request);
        }

        return redirect()->route('app.plans.choose');
    }
}