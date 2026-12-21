<?php

/*
| Every picture and video on the marketing site. One line per slot.
| Admin > Marketing media shows exactly this list. To add a slot, add a line.
| types: image, video, both. Sizes are hints, not rules.
*/
return [
    'home' => [
        'home.hero_media' => ['Home page, hero picture or video', 'both', '16:9, 1600 px wide'],
        'home.showcase_1' => ['Home page, template card 1 (only used when no templates exist yet)', 'image', '4:5, 800 px wide'],
        'home.showcase_2' => ['Home page, template card 2 (only used when no templates exist yet)', 'image', '4:5, 800 px wide'],
        'home.showcase_3' => ['Home page, template card 3 (only used when no templates exist yet)', 'image', '4:5, 800 px wide'],
        'home.showcase_4' => ['Home page, template card 4 (only used when no templates exist yet)', 'image', '4:5, 800 px wide'],
        'home.showcase_5' => ['Home page, template card 5 (only used when no templates exist yet)', 'image', '4:5, 800 px wide'],
        'home.panel_1' => ['Home page, courses / digital products panel', 'both', '16:10, 1400 px wide'],
        'home.panel_2' => ['Home page, bookings panel', 'both', '16:10, 1400 px wide'],
        'home.panel_3' => ['Home page, store panel', 'both', '16:10, 1400 px wide'],
        'home.panel_4' => ['Home page, AI marketing studio panel', 'both', '16:10, 1400 px wide'],
        'home.how_1' => ['Home page, how it works, step 1 (pick a template)', 'image', '4:3, 900 px wide'],
        'home.how_2' => ['Home page, how it works, step 2 (make it yours)', 'image', '4:3, 900 px wide'],
        'home.how_3' => ['Home page, how it works, step 3 (publish)', 'image', '4:3, 900 px wide'],
        'home.how_4' => ['Home page, how it works, step 4 (promote)', 'image', '4:3, 900 px wide'],
    ],
    // The product pages: /features/{name}. Each has one header picture or video.
    'features' => [
        'features.store' => ['Online store page, header', 'both', '16:9, 1600 px wide'],
        'features.bookings' => ['Bookings page, header', 'both', '16:9, 1600 px wide'],
        'features.courses' => ['Courses / Digital products page, header', 'both', '16:9, 1600 px wide'],
        'features.ai-builder' => ['AI builder page, header', 'both', '16:9, 1600 px wide'],
        'features.ai-studio' => ['AI marketing studio page, header', 'both', '16:9, 1600 px wide'],
        'features.whatsapp-orders' => ['WhatsApp orders page, header', 'both', '16:9, 1600 px wide'],
        'features.digital-delivery' => ['Digital delivery page, header', 'both', '16:9, 1600 px wide'],
        'features.link-in-bio' => ['Link-in-Bio page, header', 'both', '16:9, 1600 px wide'],
    ],
    // Shown on the home page (AI studio panel) and on the AI marketing studio page. Hidden until a file is uploaded.
    'studio' => [
        'studio.demo_creator' => ['AI video creator, demo video', 'both', '16:9, MP4 under 50 MB'],
        'studio.demo_recorder' => ['Demo recorder, demo video', 'both', '16:9, MP4 under 50 MB'],
    ],
    'other' => [
        'pricing.header' => ['Pricing page, header (optional)', 'image', '16:9, 1600 px wide'],
        'auth.side_media' => ['Log in and register, side picture', 'image', '4:5, 1000 px wide'],
        'blog.default_cover' => ['Blog post with no cover', 'image', '16:9, 1600 px wide'],
    ],
    // Logos and icons are handled on the Branding page.
    'brand' => [
        'brand.logo_light' => ['Logo for light backgrounds', 'logo', 'Wide, height 40 to 80 px, transparent'],
        'brand.logo_dark' => ['Logo for dark backgrounds', 'logo', 'Wide, height 40 to 80 px, transparent'],
        'brand.logo_mark' => ['Square logo mark', 'logo', 'Square, at least 128 px'],
        'brand.favicon' => ['Favicon', 'icon', 'Square, at least 512 by 512 px (PNG or SVG)'],
        'brand.og_default' => ['Default share image', 'image', '1200 by 630 px'],
    ],
];
