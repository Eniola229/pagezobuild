<?php

$env = env('BACHS_ENV', 'sandbox');

return [
    'bachs' => [
        'env' => $env,
        'base_url' => $env === 'live' ? 'https://api.bachs.io' : 'https://sandbox-api.bachs.io',
        'secret_key' => env('BACHS_SECRET_KEY'),
        // One or more signing secrets, comma separated (two during a secret rotation).
        'webhook_secrets' => array_values(array_filter(array_map('trim', explode(',', (string) env('BACHS_WEBHOOK_SECRET', ''))))),
        'webhook_tolerance_seconds' => 300,
    ],

    // Days a failed renewal keeps its access before sites go offline. Bachs retries on day 1, 4 and 9.
    'past_due_grace_days' => (int) env('BILLING_GRACE_DAYS', 9),

    'reminders' => [
        'trial_days_before' => [3, 1],
        'renewal_days_before' => [7, 1],
    ],

    'exchange_rates' => [
        'url' => 'https://open.er-api.com/v6/latest/USD',
        'attribution_url' => 'https://www.exchangerate-api.com',
        'stale_after_days' => 4,
    ],

    // Plan limit keys. label, unit. Shown on the plan form and the usage page.
    'limits' => [
        'storage_mb' => ['Storage', 'MB'],
        'max_file_mb' => ['Largest single file', 'MB'],
        'websites' => ['Websites', ''],
        'pages_per_site' => ['Pages per site', ''],
        'custom_domains' => ['Custom domains', ''],
        'ai_credits_month' => ['AI credits per month', ''],
        'promo_videos_month' => ['Ads videos per month', ''],
        'flyers_month' => ['Flyers per month', ''],
        'ad_video_max_seconds' => ['Longest ads video (5 to 60 seconds, 0 = 60)', 'sec'],
        'demo_max_seconds' => ['Longest demo video (5 to 90 seconds, 0 = 90)', 'sec'],
        'demo_videos_month' => ['Demo recordings / uploads per month', ''],
        'demo_ai_edits_month' => ['AI demo edits per month', ''],
        'storefront_chat_messages_month' => ['Storefront chat messages per month', ''],
        'products' => ['Products', ''],
        'courses' => ['Courses / Digital products', ''],
        'booking_services' => ['Booking services', ''],
        'email_subscribers' => ['Email subscribers', ''],
    ],

    'features' => [
        'store' => ['Online store', 'Sell physical and digital products.'],
        'bookings' => ['Bookings', 'Take paid or free bookings.'],
        'courses' => ['Courses / Digital products', 'Sell courses and digital products with student sign-in.'],
        'digital_products' => ['Digital products', 'Deliver downloads after payment.'],
        'donations' => ['Donations', 'Accept one-time and monthly gifts.'],
        'ai_site_generation' => ['AI site builder', 'Build a whole site from a chat.'],
        'ai_editor' => ['AI editor', 'Change a site by chatting with the AI.'],
        'custom_domains' => ['Custom domains', 'Use your own domain name.'],
        'forms' => ['Forms', 'Contact forms and email sign-up.'],
        'remove_branding' => ['Remove Pagezo branding', 'Hide the Pagezo badge on published sites.'],
        'support_widget' => ['Support chat', 'Chat with the support team.'],
        // Registered in Batch A so the owner can toggle them per plan before the phases land.
        'whatsapp_checkout' => ['WhatsApp orders', 'Let buyers check out online or order through WhatsApp.'],
        'catalog_importer' => ['Catalog importer', 'Paste social links or upload product photos and the AI builds the catalog.'],
        'sales_funnels' => ['One-prompt sales funnels', 'Sales page, checkout and thank-you page from one prompt.'],
        'protected_delivery' => ['Protected digital delivery', 'Watermarked PDFs, expiring links and download limits.'],
        'booking_deposits' => ['Smart booking deposits', 'Take deposits and no-show fees on bookings.'],
        'link_in_bio' => ['Link-in-Bio', 'A fast mini-storefront for Instagram and TikTok bios.'],
        'custom_tracking_code' => ['Custom tracking code', 'Paste Meta, TikTok and Google tags into your site.'],
        'ai_video_creator' => ['AI ads videos', 'Short ad videos for your products, courses or anything you describe.'],
        'ai_flyer_generator' => ['AI flyers', 'WhatsApp Status and Instagram flyers from your brand.'],
        'ai_copywriter' => ['AI ad copywriter', 'Captions, hooks and ad copy for every product.'],
        'demo_recorder' => ['Demo video recorder', 'Record or upload demo videos.'],
        'demo_ai_editor' => ['AI demo video editor', 'Let AI trim, zoom and caption demo videos.'],
        'smart_invoices' => ['Smart invoices', 'Branded PDF invoices and instant payment links.'],
        'storefront_ai_chat' => ['AI storefront assistant', 'A chat widget that answers buyer questions on your site.'],
    ],

    'currency_symbols' => ['USD' => '$', 'NGN' => '₦', 'GHS' => 'GH₵', 'KES' => 'KSh', 'ZAR' => 'R', 'GBP' => '£', 'EUR' => '€', 'CAD' => 'CA$'],
];
