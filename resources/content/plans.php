<?php

/*
| Starting plans. Everything here is editable in Admin > Plans.
| Prices are in USD only. Customers see a converted price in their own currency, and are charged in USD.
| Bachs product ids are empty on purpose: create the products in Bachs, then paste the ids in Admin > Plans.
*/
return [
    [
        'slug' => 'free', 'name' => 'Free', 'badge' => null, 'description' => 'Try Pagezo with one small site.',
        'sort_order' => 1, 'is_free' => true, 'monthly_price_cents' => 0, 'trial_days' => 0,
        'limits' => ['storage_mb' => 1024, 'max_file_mb' => 10, 'websites' => 1, 'pages_per_site' => 5, 'custom_domains' => 0, 'ai_credits_month' => 0, 'promo_videos_month' => 0, 'flyers_month' => 0, 'storefront_chat_messages_month' => 0, 'products' => 5, 'courses' => 1, 'booking_services' => 1, 'email_subscribers' => 100],
        'features' => ['store', 'bookings', 'courses', 'digital_products', 'donations', 'forms', 'support_widget'],
    ],
    [
        'slug' => 'starter', 'name' => 'Starter', 'badge' => null, 'description' => 'For a real business: your own domain, no Pagezo badge.',
        'sort_order' => 2, 'is_free' => false, 'monthly_price_cents' => 1200, 'trial_days' => 7,
        'limits' => ['storage_mb' => 10240, 'max_file_mb' => 100, 'websites' => 3, 'pages_per_site' => 20, 'custom_domains' => 1, 'ai_credits_month' => 0, 'promo_videos_month' => 0, 'flyers_month' => 0, 'storefront_chat_messages_month' => 0, 'products' => 100, 'courses' => 5, 'booking_services' => 5, 'email_subscribers' => 2000],
        'features' => ['store', 'bookings', 'courses', 'digital_products', 'donations', 'forms', 'support_widget', 'custom_domains', 'remove_branding', 'link_in_bio', 'custom_tracking_code', 'whatsapp_checkout', 'booking_deposits', 'smart_invoices'],
    ],
    [
        'slug' => 'pro', 'name' => 'Pro', 'badge' => 'Most popular', 'description' => 'More room, plus the AI builder, AI editor and AI marketing studio.',
        'sort_order' => 3, 'is_free' => false, 'monthly_price_cents' => 2900, 'trial_days' => 7,
        'limits' => ['storage_mb' => 51200, 'max_file_mb' => 200, 'websites' => 10, 'pages_per_site' => 50, 'custom_domains' => 5, 'ai_credits_month' => 300, 'promo_videos_month' => 3, 'flyers_month' => 10, 'storefront_chat_messages_month' => 200, 'products' => 1000, 'courses' => 50, 'booking_services' => 25, 'email_subscribers' => 20000],
        'features' => ['store', 'bookings', 'courses', 'digital_products', 'donations', 'forms', 'support_widget', 'custom_domains', 'remove_branding', 'ai_site_generation', 'ai_editor', 'link_in_bio', 'custom_tracking_code', 'whatsapp_checkout', 'booking_deposits', 'smart_invoices', 'catalog_importer', 'sales_funnels', 'protected_delivery', 'ai_video_creator', 'ai_flyer_generator', 'ai_copywriter', 'storefront_ai_chat'],
    ],
];
