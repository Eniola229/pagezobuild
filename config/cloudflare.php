<?php

/* Cloudflare for SaaS (seller custom domains) and the Worker that sits in front of the host. */
return [
    'api_token'    => env('CF_API_TOKEN'),
    'zone_id'      => env('CF_ZONE_ID'),

    // What sellers point their CNAME at, for example connect.pagezo.app
    'cname_target' => env('CF_CNAME_TARGET'),

    // Must be the same value as EDGE_SECRET on the Cloudflare Worker.
    'edge_secret'  => env('CF_EDGE_SECRET'),
];
