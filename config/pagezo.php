<?php

/*
|--------------------------------------------------------------------------
| Pagezo Build settings
|--------------------------------------------------------------------------
| Every domain, host and scheme comes from .env. No domain name is ever typed
| anywhere else in the code.
*/

$version = '1.1.0';

$domains = array_values(array_filter(array_map(
    fn ($d) => strtolower(trim($d)),
    explode(',', (string) env('PAGEZO_DOMAINS', 'pagezo.test'))
)));

return [
    'version' => $version,
    'name' => env('APP_NAME', 'Pagezo Build'),

    // First domain is the primary (canonical) one.
    'domains' => $domains,
    'primary_domain' => $domains[0] ?? 'pagezo.test',
    'admin_host' => strtolower((string) env('PAGEZO_ADMIN_HOST', 'admin.pagezo.test')),
    'scheme' => env('PAGEZO_SCHEME', 'http'),

    // Slugs nobody can take for a free subdomain.
    'reserved_slugs' => [
        'www', 'admin', 'app', 'api', 'mail', 'ftp', 'cpanel', 'cdn', 'static', 'assets',
        'support', 'help', 'blog', 'status', 'webmail', 'smtp', 'imap', 'pop', 'ns1', 'ns2',
        'connect', 'fallback', 'origin', 'dashboard', 'login', 'register', 'billing', 'docs', 'dev', 'staging', 'test',
    ],

    // Admin safety
    'admin' => [
        'ip_allowlist' => array_values(array_filter(array_map('trim', explode(',', (string) env('PAGEZO_ADMIN_IP_ALLOWLIST', ''))))),
        'max_failed_logins' => 5,
        'lockout_minutes' => 15,
        'invite_hours' => 72,
        'session_lifetime' => 60,
        'issuer' => env('PAGEZO_2FA_ISSUER', 'Pagezo Build'),
    ],

    // Cloudflare proxy ranges. Used to read the real visitor IP from CF-Connecting-IP.
    // Refresh with: php artisan pagezo:cloudflare-ips  (or copy from https://www.cloudflare.com/ips/ )
    'cloudflare_ranges' => [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22',
        '141.101.64.0/18', '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20',
        '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
        '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32',
        '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ],

    // Currencies a customer can pick as their display currency
    'currencies' => ['USD', 'NGN'],

    // Country -> display currency (everything else shows USD)
    'country_currency' => ['NG' => 'NGN'],

    // Custom domains (Phase 2). Three swappable drivers; pick one in .env.
    'domain_driver' => env('PAGEZO_DOMAIN_DRIVER', 'pxxl'),
    'domain' => [
        'cpanel_host'  => env('CPANEL_HOST'),
        'cpanel_user'  => env('CPANEL_USER'),
        'cpanel_token' => env('CPANEL_API_TOKEN'),
        'server_ip'    => env('SERVER_IP'),
    ],

    // The editor's local files (committed, no CDN, no Node on the server).
    'editor' => [
        'grapesjs_js' => '/vendor/grapesjs/grapes.min.js',
        'grapesjs_css' => '/vendor/grapesjs/grapes.min.css',
    ],
];
