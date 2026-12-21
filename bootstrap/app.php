<?php

use App\Http\Middleware\AdminAccess;
use App\Http\Middleware\CloudflareRealIp;
use App\Http\Middleware\EnsureNotSuspended;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ServeStaticSite;
use App\Http\Middleware\SetSessionCookie;
use App\Support\Hosts;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Published seller sites answer from static files before anything else boots.
        $middleware->prepend(ServeStaticSite::class);

        // Real visitor IP when the site sits behind Cloudflare.
        $middleware->prepend(CloudflareRealIp::class);

        // Pxxl terminates HTTPS in front of the app: take the visitor's IP and https from its proxy.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

        // Admin and user sessions use different cookie names.
        $middleware->web(prepend: [SetSessionCookie::class]);
        $middleware->web(append: [SecurityHeaders::class]);

        // One-click unsubscribe is posted by the mail provider, so it has no CSRF token.
        $middleware->validateCsrfTokens(except: [
            'newsletter/unsubscribe/*',
            'webhooks/*',
            '_pz/pay/webhook/*',
        ]);
        $middleware->alias([
            'admin.access' => AdminAccess::class,
            'not.suspended' => EnsureNotSuspended::class,
            'plan.chosen' => \App\Http\Middleware\EnsurePlanChosen::class,
        ]);

        $middleware->redirectGuestsTo(fn (Request $request) => Hosts::isAdmin($request->getHost())
            ? route('admin.login')
            : route('login'));

        $middleware->redirectUsersTo(fn (Request $request) => Hosts::isAdmin($request->getHost())
            ? route('admin.dashboard')
            : route('app.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();