<?php

/*
| Browser pixel plus server event for Pagezo's own site only (not sellers' sites).
| Credentials come from .env. Names are the platforms' own standard event names:
| check them against each platform's current docs if you add events.
| 'server' false means: browser only (page views are not worth a server call).
*/
return [
    'services' => [
        'meta' => [
            'label' => 'Meta (Pixel and Conversions API)',
            'pixel_id' => env('META_PIXEL_ID'),
            'access_token' => env('META_CAPI_TOKEN'),
            'graph_version' => env('META_GRAPH_VERSION', 'v25.0'),
            'test_event_code' => env('META_TEST_EVENT_CODE'),
        ],
        'tiktok' => [
            'label' => 'TikTok (Pixel and Events API)',
            'pixel_id' => env('TIKTOK_PIXEL_ID'),
            'access_token' => env('TIKTOK_ACCESS_TOKEN'),
            'test_event_code' => env('TIKTOK_TEST_EVENT_CODE'),
        ],
        'x' => [
            'label' => 'X (Pixel and Conversion API)',
            'pixel_id' => env('X_PIXEL_ID'),
            'consumer_key' => env('X_CONSUMER_KEY'),
            'consumer_secret' => env('X_CONSUMER_SECRET'),
            'access_token' => env('X_ACCESS_TOKEN'),
            'access_secret' => env('X_ACCESS_SECRET'),
        ],
    ],

    // internal event => platform event names. X needs an event id made in X Events Manager (env).
    'events' => [
        'page_view' => ['label' => 'Page view', 'server' => false, 'meta' => 'PageView', 'tiktok' => 'Pageview', 'x' => null],
        'view_content' => ['label' => 'Pricing and template pages', 'server' => false, 'meta' => 'ViewContent', 'tiktok' => 'ViewContent', 'x' => env('X_EVENT_ID_VIEW_CONTENT')],
        'registration' => ['label' => 'Sign-up completed', 'server' => true, 'meta' => 'CompleteRegistration', 'tiktok' => 'CompleteRegistration', 'x' => env('X_EVENT_ID_REGISTRATION')],
        'trial_started' => ['label' => 'Free trial started', 'server' => true, 'meta' => 'StartTrial', 'tiktok' => 'StartTrial', 'x' => env('X_EVENT_ID_TRIAL_STARTED')],
        'checkout_started' => ['label' => 'Checkout opened', 'server' => true, 'meta' => 'InitiateCheckout', 'tiktok' => 'InitiateCheckout', 'x' => env('X_EVENT_ID_CHECKOUT_STARTED')],
        'subscription_started' => ['label' => 'First paid subscription', 'server' => true, 'meta' => 'Subscribe', 'tiktok' => 'Subscribe', 'x' => env('X_EVENT_ID_SUBSCRIPTION_STARTED')],
        'purchase' => ['label' => 'Every successful payment (also renewals)', 'server' => true, 'meta' => 'Purchase', 'tiktok' => 'CompletePayment', 'x' => env('X_EVENT_ID_PURCHASE')],
        'lead' => ['label' => 'Contact form', 'server' => true, 'meta' => 'Lead', 'tiktok' => 'SubmitForm', 'x' => env('X_EVENT_ID_LEAD')],
    ],
];
