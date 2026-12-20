<?php

use Database\Seeders\Templates\Kit;

/**
 * Batch 2: Corporate, Local Service (Business), Designer, Photographer (Portfolio).
 * All names, people, prices and copy are sample content for the owner to replace.
 * No reviews and no statistics are invented.
 */
return function (): array {
    $out = [];

    // ---------------------------------------------------------------- Corporate
    $k = new Kit('corporate', 'Northgate Projects');
    $links = $k->links(['Services' => '/#services']);

    $out['corporate'] = [
        'name' => 'Corporate', 'category' => 'Business', 'sort' => 41,
        'description' => 'Established company: full-width photo hero, service columns, project process and recent work.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#334155', 'color_heading' => '#0b1f3a',
            'color_accent' => '#1a63d6', 'color_accent_text' => '#ffffff', 'color_accent2' => '#9cc3ff',
            'color_band' => '#eef2f7', 'color_card' => '#ffffff', 'color_cta' => '#0b1f3a', 'color_line' => 'rgba(11, 31, 58, .16)',
            'color_footer' => '#08172c', 'color_footer_text' => '#b8c4d6',
            'font_heading' => "'Plus Jakarta Sans', system-ui, sans-serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '4px', 'width' => '1180px',
        ],
        'pages' => $k->pages(
            $k->nav($links, 'Request a proposal', '/contact'),
            $k->footer('Project delivery, maintenance and advisory for commercial and residential clients.', $links, '300 Sample Way, Atlanta, GA 30303', 'Mon to Fri, 8am to 5pm'),
            [
                $k->b('hero', [
                    'layout' => 'cover', 'eyebrow' => 'Project delivery and maintenance',
                    'heading' => 'Work that ships on time',
                    'sub' => 'We plan, build and maintain commercial and residential projects. One team, one point of contact and a clear report every week.',
                    'button_text' => 'Request a proposal', 'button_url' => '/contact', 'button2_text' => 'Our services', 'button2_url' => '#services',
                    'image' => $k->pic('corporate-hero', 16, 9), 'image_alt' => 'Three engineers in hard hats and safety vests walking a building site at golden hour',
                ]),
                $k->b('features', [
                    'anchor' => 'services', 'center' => false, 'heading' => 'What we do', 'subheading' => 'Four services, one accountable team.',
                    'cards' => [
                        ['title' => 'Project delivery', 'text' => 'From plan to handover with fixed milestones and a named project manager.'],
                        ['title' => 'Maintenance', 'text' => 'Scheduled inspections and fast fixes so your building keeps working.'],
                        ['title' => 'Build-out and renovation', 'text' => 'Offices, shops and homes updated with as little disruption as possible.'],
                        ['title' => 'Advisory', 'text' => 'An independent review of plans and quotes before you commit your budget.'],
                    ],
                ]),
                $k->b('about', [
                    'eyebrow' => 'Who we are', 'heading' => 'One team from plan to handover',
                    'text' => 'Northgate Projects is a team of engineers and project managers. You deal with the same people from the first site visit to the final inspection, and you always know where the work stands.',
                    'points' => ['A named project manager on every job', 'A written progress report every week', 'Clear costs agreed before work starts'],
                    'button_text' => 'About us', 'button_url' => '/about',
                    'image' => $k->pic('corporate-about', 4, 5), 'image_alt' => 'A white man and a Black woman reviewing building plans on site',
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'center' => false, 'heading' => 'How a project runs',
                    'items' => [
                        ['title' => 'Brief', 'text' => 'We visit, listen and confirm what you need and by when.'],
                        ['title' => 'Plan and price', 'text' => 'You receive a clear scope, schedule and fixed price.'],
                        ['title' => 'Build', 'text' => 'We deliver in stages and report to you every week.'],
                        ['title' => 'Handover and care', 'text' => 'We inspect together, hand over and stay on for maintenance.'],
                    ],
                ]),
                $k->b('gallery', [
                    'center' => false, 'heading' => 'Recent projects',
                    'images' => [
                        ['url' => $k->pic('corporate-project-1', 4, 3), 'alt' => 'A finished open-plan office with desks and daylight', 'caption' => 'Office build-out'],
                        ['url' => $k->pic('corporate-project-2', 4, 3), 'alt' => 'A modern apartment block with balconies', 'caption' => 'Residential block'],
                        ['url' => $k->pic('corporate-project-3', 4, 3), 'alt' => 'The inside of a warehouse with new lighting and racking', 'caption' => 'Warehouse upgrade'],
                    ],
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Questions clients ask',
                    'items' => [
                        ['q' => 'Do you work on small projects?', 'a' => 'Yes. We take on small renovations and repairs as well as larger builds.'],
                        ['q' => 'Can you start with a site survey?', 'a' => 'Yes. A site visit is how every proposal begins, so the price reflects the real conditions.'],
                        ['q' => 'How do you report progress?', 'a' => 'You receive a short written update with photographs every week.'],
                        ['q' => 'Do you offer ongoing maintenance?', 'a' => 'Yes. We can agree a monthly or quarterly plan after handover.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Tell us about your project', 'text' => 'Send a few details and we will arrange a site visit.', 'button_text' => 'Request a proposal', 'button_url' => '/contact', 'button2_text' => 'Call the office', 'button2_url' => 'tel:+15550100100']),
            ],
            [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'About us', 'heading' => 'Built on plain dealing',
                    'text' => "Northgate Projects was set up by engineers who were tired of vague quotes and missed dates.\n\nWe agree the scope in writing, price it clearly and report every week, so nothing about your project is a surprise.",
                    'image' => $k->pic('corporate-about', 4, 5), 'image_alt' => 'A white man and a Black woman reviewing building plans on site',
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'How we work',
                    'cards' => [
                        ['title' => 'Clear scope', 'text' => 'Every job starts with a written scope you can check.'],
                        ['title' => 'Fixed milestones', 'text' => 'We tie payments to finished stages, not to promises.'],
                        ['title' => 'Honest reporting', 'text' => 'Delays and changes are reported as soon as we know.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Let us look at your site', 'text' => 'Book a site visit and receive a proposal.', 'button_text' => 'Contact us', 'button_url' => '/contact']),
            ],
            [$k->contact('Contact us', 'Tell us about your project or ask for a site visit. We reply within one business day.', '300 Sample Way, Atlanta, GA 30303', 'Mon to Fri, 8am to 5pm')]
        ),
    ];

    // ------------------------------------------------------------ Local Service
    $k = new Kit('localservice', 'FixRight Home Services');
    $links = $k->links(['Services' => '/#services', 'Prices' => '/#prices']);

    $out['local-service'] = [
        'name' => 'Local Service', 'category' => 'Business', 'sort' => 42,
        'description' => 'Neighborhood repair business: one bold promise, fixed price list and quote by WhatsApp.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#374151', 'color_heading' => '#1f2937',
            'color_accent' => '#f59e0b', 'color_accent_text' => '#1f2937', 'color_accent2' => '#b45309',
            'color_band' => '#fff4d6', 'color_card' => '#ffffff', 'color_cta' => '#f59e0b', 'color_line' => 'rgba(31, 41, 55, .16)',
            'color_footer' => '#1f2937', 'color_footer_text' => '#d1d5db',
            'font_heading' => "'DM Sans', system-ui, sans-serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '8px', 'width' => '1120px',
        ],
        'pages' => $k->pages(
            $k->nav($links, 'Get a quote', Kit::WA),
            $k->footer('Plumbing, electrical and general repairs for homes and small shops, with fixed prices and a repair warranty.', $links, '88 Sample Lane, Columbus, OH 43215', 'Mon to Sat, 7am to 7pm; Sun, emergencies only'),
            [
                $k->b('hero', [
                    'variant' => 'localservice', 'eyebrow' => 'Plumbing, electrical and repairs',
                    'heading' => 'We fix it today',
                    'sub' => 'Send a photo of the problem on WhatsApp and get a fixed price in minutes. Same-day visits inside the city.',
                    'button_text' => 'Get a quote on WhatsApp', 'button_url' => Kit::WA, 'button2_text' => 'See prices', 'button2_url' => '#prices',
                    'points' => ['Fixed price before we start', 'Same-day visits inside the city', '30-day warranty on repairs'],
                    'image' => $k->pic('localservice-hero', 4, 5), 'image_alt' => 'A smiling technician with a toolbox standing at a front door',
                ]),
                $k->b('features', [
                    'anchor' => 'services', 'center' => false, 'heading' => 'What we repair',
                    'cards' => [
                        ['title' => 'Plumbing', 'text' => 'Leaks, blocked drains, taps, toilets and water tanks.'],
                        ['title' => 'Electrical', 'text' => 'Sockets, switches, lighting, fans and fault finding.'],
                        ['title' => 'Appliances', 'text' => 'Fridges, washing machines and cookers checked and repaired.'],
                        ['title' => 'General repairs', 'text' => 'Doors, locks, shelves, tiles and small building jobs.'],
                    ],
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'center' => false, 'heading' => 'How it works',
                    'items' => [
                        ['title' => 'Send a photo', 'text' => 'Message us on WhatsApp with a photo and your area.'],
                        ['title' => 'Get a fixed price', 'text' => 'We reply with a price and a time slot. No surprises.'],
                        ['title' => 'We fix it', 'text' => 'A technician arrives, repairs it and tidies up.'],
                    ],
                ]),
                $k->b('menu', [
                    'anchor' => 'prices', 'center' => false, 'heading' => 'Fixed prices', 'subheading' => 'Call-out is included. Parts are charged at cost.',
                    'groups' => [
                        ['title' => 'Plumbing', 'items' => [
                            ['name' => 'Fix a leaking faucet', 'price' => '$95'],
                            ['name' => 'Unclog a sink', 'price' => '$140'],
                            ['name' => 'Repair a toilet tank', 'price' => '$180'],
                        ]],
                        ['title' => 'Electrical', 'items' => [
                            ['name' => 'Replace an outlet or switch', 'price' => '$85'],
                            ['name' => 'Install a ceiling fan', 'price' => '$175'],
                            ['name' => 'Electrical troubleshooting, first hour', 'price' => '$120'],
                        ]],
                    ],
                ]),
                $k->b('text', [
                    'center' => false, 'heading' => 'Areas we cover',
                    'text' => 'Downtown, Short North, German Village, Clintonville, Grandview and Franklinton on the same day. Further out in Columbus? Message us and we will tell you when we can come.',
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Questions people ask',
                    'items' => [
                        ['q' => 'How fast can you come?', 'a' => 'Inside the city, usually the same day. You choose a time slot on WhatsApp.'],
                        ['q' => 'Do you give a warranty?', 'a' => 'Yes. Every repair carries a 30-day warranty on our work.'],
                        ['q' => 'Do you bring the parts?', 'a' => 'We carry common parts. For anything else we tell you the cost before we buy it.'],
                        ['q' => 'How do I pay?', 'a' => 'By card, bank transfer or cash once the job is finished and you are happy.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Got a problem? Send a photo.', 'text' => 'Most quotes come back in a few minutes.', 'button_text' => 'Get a quote on WhatsApp', 'button_url' => Kit::WA, 'button2_text' => 'Call us', 'button2_url' => 'tel:+15550100100']),
            ],
            [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'About us', 'heading' => 'Local technicians, honest prices',
                    'text' => "FixRight is a small team of technicians who live and work in this part of the city.\n\nWe give you the price before we start, arrive when we say we will and stand behind the repair.",
                    'points' => ['Fixed prices before work starts', 'Arrive in your chosen time slot', '30-day warranty on our work'],
                    'image' => $k->pic('localservice-team', 4, 5), 'image_alt' => 'An Asian woman and a white man in work shirts with tool bags',
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'How we work',
                    'cards' => [
                        ['title' => 'Price first', 'text' => 'You approve the cost before we pick up a tool.'],
                        ['title' => 'On time', 'text' => 'We message you when we are on our way.'],
                        ['title' => 'Tidy finish', 'text' => 'We clear up and check the repair with you.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Need a repair?', 'text' => 'Send a photo and we will quote you.', 'button_text' => 'Get a quote', 'button_url' => Kit::WA]),
            ],
            [$k->contact('Get in touch', 'The fastest way is WhatsApp. You can also call or send a message here.', '88 Sample Lane, Columbus, OH 43215', 'Mon to Sat, 7am to 7pm; Sun, emergencies only')]
        ),
    ];

    // ----------------------------------------------------------------- Designer
    $k = new Kit('designer', 'Studio Mei');
    $links = $k->links(['Work' => '/#work']);

    $out['designer'] = [
        'name' => 'Designer', 'category' => 'Portfolio', 'sort' => 51,
        'description' => 'Brand and web designer: oversized headline, masonry work grid, tile services and project rates.',
        'theme' => [
            'color_bg' => '#f5f5f7', 'color_text' => '#3b3b4a', 'color_heading' => '#14141f',
            'color_accent' => '#5b3df5', 'color_accent_text' => '#ffffff', 'color_accent2' => '#14141f',
            'color_band' => '#e9e9ee', 'color_card' => '#ffffff', 'color_cta' => '#14141f', 'color_line' => 'rgba(20, 20, 31, .16)',
            'color_footer' => '#14141f', 'color_footer_text' => '#b9b9c6',
            'font_heading' => "'Playfair Display', Georgia, serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '6px', 'width' => '1200px',
        ],
        'pages' => $k->pages(
            $k->nav($links, 'Start a project', '/contact'),
            $k->footer('An independent design studio for brands, packaging and websites.', $links, 'Studio 4, 48 Sample Yard, Brooklyn, NY 11201', 'Mon to Fri, 10am to 5pm'),
            [
                $k->b('hero', [
                    'eyebrow' => 'Brand, packaging and web design',
                    'heading' => 'Design that sells, not just decorates',
                    'sub' => 'Brands, packaging and websites for small teams who want to look as good as they work.',
                    'button_text' => 'See selected work', 'button_url' => '#work', 'button2_text' => 'Start a project', 'button2_url' => '/contact',
                    'note' => 'Now booking projects for next month.',
                ]),
                $k->b('gallery', [
                    'anchor' => 'work', 'center' => false, 'heading' => 'Selected work',
                    'images' => [
                        ['url' => $k->pic('designer-work-1', 4, 5), 'alt' => 'Packaging for a coffee roaster in earthy colors', 'caption' => 'Brand identity for a coffee roaster'],
                        ['url' => $k->pic('designer-work-2', 1, 1), 'alt' => 'A skincare range in minimal pastel bottles', 'caption' => 'Packaging for a skincare range'],
                        ['url' => $k->pic('designer-work-3', 3, 4), 'alt' => 'A website shown on a laptop and a phone', 'caption' => 'Website for a law firm'],
                        ['url' => $k->pic('designer-work-4', 3, 4), 'alt' => 'A bold abstract poster for a music festival', 'caption' => 'Poster series for a music festival'],
                        ['url' => $k->pic('designer-work-5', 4, 5), 'alt' => 'A printed restaurant menu on a table', 'caption' => 'Menu design for a restaurant'],
                        ['url' => $k->pic('designer-work-6', 1, 1), 'alt' => 'A set of colorful app icons', 'caption' => 'App icons and illustrations'],
                    ],
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'What I do',
                    'cards' => [
                        ['title' => 'Brand identity', 'text' => 'Logo, color, type and a short guide so your brand stays consistent.'],
                        ['title' => 'Packaging', 'text' => 'Labels, boxes and bottles that stand out on a shelf and in a photo.'],
                        ['title' => 'Websites', 'text' => 'Clear, fast sites designed around what your customers need to do.'],
                        ['title' => 'Print and campaigns', 'text' => 'Posters, menus, flyers and social media sets.'],
                    ],
                ]),
                $k->b('about', [
                    'eyebrow' => 'About the studio', 'heading' => 'You work with me, not an account manager',
                    'text' => 'I am a designer who works directly with founders. We talk about what you sell and who buys it, and the design follows from that.',
                    'points' => ['One designer from brief to final files', 'Clear rounds of revisions', 'All files and fonts handed over'],
                    'button_text' => 'More about me', 'button_url' => '/about',
                    'image' => $k->pic('designer-portrait', 3, 4), 'image_alt' => 'A designer at her desk with color swatches',
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'center' => false, 'heading' => 'How a project runs',
                    'items' => [
                        ['title' => 'Brief', 'text' => 'We talk through your business, your customers and your goals.'],
                        ['title' => 'Direction', 'text' => 'You see two or three routes and choose one to develop.'],
                        ['title' => 'Design', 'text' => 'I refine the chosen route with your feedback.'],
                        ['title' => 'Handover', 'text' => 'You receive final files, fonts and a short guide.'],
                    ],
                ]),
                $k->b('pricing', [
                    'center' => false, 'heading' => 'Project rates', 'subheading' => 'Starting prices. Every project is quoted after the brief.',
                    'plans' => [
                        ['name' => 'Logo and identity', 'price' => '$1,500', 'period' => 'from', 'features' => ['Two directions', 'Logo, colors and type', 'Brand guide'], 'button_text' => 'Ask for a quote', 'button_url' => '/contact'],
                        ['name' => 'Packaging', 'price' => '$2,000', 'period' => 'from', 'features' => ['One product or range', 'Print-ready files', 'Mockups'], 'button_text' => 'Ask for a quote', 'button_url' => '/contact'],
                        ['name' => 'Website design', 'price' => '$2,500', 'period' => 'from', 'features' => ['Up to five pages', 'Phone and desktop layouts', 'Developer handover'], 'button_text' => 'Ask for a quote', 'button_url' => '/contact'],
                    ],
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Questions people ask',
                    'items' => [
                        ['q' => 'How long does a project take?', 'a' => 'A logo and identity usually takes three to four weeks. Packaging and websites take longer, and I will give you a date in the quote.'],
                        ['q' => 'How many revisions are included?', 'a' => 'Two clear rounds of changes are included. More can be added if you need them.'],
                        ['q' => 'Do you work with clients outside the United States?', 'a' => 'Yes. Most meetings are by video call and files are shared online.'],
                        ['q' => 'Who owns the final design?', 'a' => 'You do, once the final invoice is paid.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Have a project in mind?', 'text' => 'Send a short note about your business and what you need.', 'button_text' => 'Start a project', 'button_url' => '/contact', 'button2_text' => 'See the work', 'button2_url' => '#work']),
            ],
            [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'About', 'heading' => 'A small studio with a clear process',
                    'text' => "Studio Mei designs brands, packaging and websites for small teams.\n\nI keep the studio small on purpose. You talk to the designer, decisions are quick and the work gets my full attention.",
                    'image' => $k->pic('designer-portrait', 3, 4), 'image_alt' => 'A designer at her desk with color swatches',
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'What guides my work',
                    'cards' => [
                        ['title' => 'Clarity first', 'text' => 'If a customer cannot understand it quickly, it is not finished.'],
                        ['title' => 'Fewer, better choices', 'text' => 'I show strong options, not a long list.'],
                        ['title' => 'Built to last', 'text' => 'Files and guides you can hand to any printer or developer.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Let’s work together', 'text' => 'Tell me about your project.', 'button_text' => 'Start a project', 'button_url' => '/contact']),
            ],
            [$k->contact('Start a project', 'Tell me what you are making and when you need it. I reply within two business days.', 'Studio 4, 48 Sample Yard, Brooklyn, NY 11201', 'Mon to Fri, 10am to 5pm')]
        ),
    ];

    // ------------------------------------------------------------ Photographer
    $k = new Kit('photographer', 'Light and Frame');
    $links = $k->links(['Portfolio' => '/#portfolio']);

    $out['photographer'] = [
        'name' => 'Photographer', 'category' => 'Portfolio', 'sort' => 52,
        'description' => 'Photography portfolio: full-screen hero, contact-sheet grid and a session price list.',
        'theme' => [
            'color_bg' => '#000000', 'color_text' => '#c9c9c9', 'color_heading' => '#ffffff',
            'color_accent' => '#ffffff', 'color_accent_text' => '#000000', 'color_accent2' => '#b8b8b8',
            'color_band' => '#141414', 'color_card' => '#0d0d0d', 'color_cta' => '#141414', 'color_line' => 'rgba(255, 255, 255, .2)',
            'color_footer' => '#111111', 'color_footer_text' => '#a8a8a8',
            'font_heading' => "'Cormorant Garamond', Georgia, serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '0px', 'width' => '1240px',
        ],
        'pages' => $k->pages(
            $k->nav($links, 'Book a session', '/contact'),
            $k->footer('Portraits, weddings and brand photography in natural light, across the United States.', $links, 'Studio in Los Angeles, CA. Travel nationwide.', 'By appointment, Mon to Sat'),
            [
                $k->b('hero', [
                    'layout' => 'cover',
                    'heading' => 'Photos you will still love in ten years',
                    'sub' => 'Portraits, weddings and brand shoots across the United States, in natural light.',
                    'button_text' => 'View portfolio', 'button_url' => '#portfolio', 'button2_text' => 'Book a session', 'button2_url' => '/contact',
                    'image' => $k->pic('photographer-hero', 16, 9), 'image_alt' => 'A couple laughing together on a beach at sunset, photographed in warm natural light',
                ]),
                $k->b('gallery', [
                    'anchor' => 'portfolio', 'center' => false, 'heading' => 'Portfolio',
                    'images' => [
                        ['url' => $k->pic('photographer-1', 2, 3), 'alt' => 'A bride and groom laughing outdoors', 'caption' => 'Wedding'],
                        ['url' => $k->pic('photographer-2', 2, 3), 'alt' => 'A portrait of an Asian woman in window light', 'caption' => 'Portrait'],
                        ['url' => $k->pic('photographer-3', 2, 3), 'alt' => 'A founder photographed in her workshop', 'caption' => 'Brand shoot'],
                        ['url' => $k->pic('photographer-4', 2, 3), 'alt' => 'An engaged couple walking through a garden', 'caption' => 'Engagement'],
                        ['url' => $k->pic('photographer-5', 2, 3), 'alt' => 'A fashion portrait of a model in bold color', 'caption' => 'Editorial'],
                        ['url' => $k->pic('photographer-6', 2, 3), 'alt' => 'A portrait of a white man in soft evening light', 'caption' => 'Portrait'],
                    ],
                ]),
                $k->b('about', [
                    'eyebrow' => 'About', 'heading' => 'Natural light, real moments',
                    'text' => 'I photograph people as they are. No stiff poses and no heavy retouching, just good light, a relaxed pace and pictures that feel like you.',
                    'points' => ['Relaxed, guided sessions', 'Edited photos delivered in an online gallery', 'Prints and albums available'],
                    'button_text' => 'About me', 'button_url' => '/about',
                    'image' => $k->pic('photographer-portrait', 4, 5), 'image_alt' => 'A white male photographer holding a camera in a bright studio',
                ]),
                $k->b('pricing', [
                    'center' => false, 'heading' => 'Sessions', 'subheading' => 'Every session includes edited digital copies.',
                    'plans' => [
                        ['name' => 'Portrait', 'price' => '$250', 'features' => ['1 hour', '15 edited photos'], 'button_text' => 'Book', 'button_url' => '/contact'],
                        ['name' => 'Brand shoot', 'price' => '$650', 'features' => ['Half day', '30 edited photos', 'Commercial usage license'], 'button_text' => 'Book', 'button_url' => '/contact'],
                        ['name' => 'Wedding', 'price' => '$2,500', 'features' => ['Full day', '300 or more edited photos', 'Private online gallery'], 'button_text' => 'Book', 'button_url' => '/contact'],
                    ],
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'center' => false, 'heading' => 'From booking to gallery',
                    'items' => [
                        ['title' => 'Book', 'text' => 'Choose a date and pay a deposit to hold it.'],
                        ['title' => 'Plan', 'text' => 'We agree places, timings and the look you want.'],
                        ['title' => 'Shoot', 'text' => 'A relaxed session with gentle direction.'],
                        ['title' => 'Receive', 'text' => 'Your edited photos arrive in a private online gallery.'],
                    ],
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Questions people ask',
                    'items' => [
                        ['q' => 'How long until I get my photos?', 'a' => 'Portraits take about one week. Weddings take about four weeks.'],
                        ['q' => 'Do you travel?', 'a' => 'Yes. Travel inside Los Angeles is included. For other cities we agree a travel fee in advance.'],
                        ['q' => 'Can I print the photos?', 'a' => 'Yes. You receive full-resolution files for personal printing.'],
                        ['q' => 'What if it rains?', 'a' => 'We move the session to a covered location or a new date at no extra cost.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Let’s make something worth keeping', 'text' => 'Tell me about your session and your date.', 'button_text' => 'Book a session', 'button_url' => '/contact']),
            ],
            [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'About', 'heading' => 'A calm photographer for people who dislike posing',
                    'text' => "Light and Frame is a one-person studio working across the United States.\n\nI take time to get to know you before the camera comes out, so the pictures look like you on a good day.",
                    'image' => $k->pic('photographer-portrait', 4, 5), 'image_alt' => 'A white male photographer holding a camera in a bright studio',
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'My approach',
                    'cards' => [
                        ['title' => 'Natural light', 'text' => 'I use window light and open shade wherever possible.'],
                        ['title' => 'Light direction', 'text' => 'Gentle prompts rather than stiff poses.'],
                        ['title' => 'Careful editing', 'text' => 'Honest color and skin tones, nothing overdone.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Ready to book?', 'text' => 'Send your date and the kind of session you want.', 'button_text' => 'Book a session', 'button_url' => '/contact']),
            ],
            [$k->contact('Book a session', 'Tell me the date, the place and what you have in mind. I reply within one business day.', 'Studio in Los Angeles, CA. Travel nationwide.', 'By appointment, Mon to Sat')]
        ),
    ];

    return $out;
};
