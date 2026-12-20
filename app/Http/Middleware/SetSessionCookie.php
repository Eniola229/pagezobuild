<?php

namespace App\Http\Middleware;

use App\Support\Hosts;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetSessionCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Hosts::isAdmin($request->getHost())) {
            config([
                'session.cookie' => 'pagezo_admin_session',
                'session.lifetime' => config('pagezo.admin.session_lifetime'),
            ]);
        } else {
            config(['session.cookie' => 'pagezo_session']);
        }

        return $next($request);
    }
}
