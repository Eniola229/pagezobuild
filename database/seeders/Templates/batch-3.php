<?php

use Database\Seeders\Templates\Kit;

/**
 * Batch 3: Charity, Community Fund (Giving), Creator Bio, Shop Bio (Link-in-Bio).
 * All names, people, prices and copy are sample content for the owner to replace.
 * No reviews and no statistics are invented. Replace every "#" link with your real link
 * (your payment page, your shop, your video channel).
 */
return function (): array {
    $out = [];

    // ------------------------------------------------------------------ Charity
    $k = new Kit('charity', 'Hope Bridge Foundation');
    $links = $k->links(['Our work' => '/#work', 'Give' => '/#give']);

    $out['charity'] = [
        'name' => 'Charity', 'category' => 'Giving', 'sort' => 61,
        'description' => 'NGO site: photo hero with a message card, where gifts go, ways to give and a transparency process.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#374151', 'color_heading' => '#14301f',
            'color_accent' => '#166534', 'color_accent_text' => '#ffffff', 'color_accent2' => '#e0a526',
            'color_band' => '#eaf4e6', 'color_card' => '#ffffff', 'color_cta' => '#166534', 'color_line' => 'rgba(20, 48, 31, .16)',
            'color_footer' => '#14301f', 'color_footer_text' => '#c3d8c9',
            'font_heading' => "'Lora', Georgia, serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '6px', 'width' => '1180px',
        ],
        'pages' => $k->pages(
            $k->nav($links, 'Give now', '/#give'),
            $k->footer('A registered nonprofit supporting education, nutrition and basic health in local communities.', $links, '700 Sample Road, Detroit, MI 48201', 'Office: Mon to Fri, 9am to 5pm'),
            [
                $k->b('hero', [
                    'variant' => 'charity',
                    'heading' => 'Small gifts, big change',
                    'sub' => 'Monthly givers fund school kits, hot meals and basic health checks in local communities. One-time gifts go exactly where you choose.',
                    'button_text' => 'Give now', 'button_url' => '#give', 'button2_text' => 'See our work', 'button2_url' => '#work',
                    'image' => $k->pic('charity-hero', 16, 9), 'image_alt' => 'Volunteers packing boxes of school supplies together in a community hall',
                ]),
                $k->b('features', [
                    'anchor' => 'work', 'center' => false, 'heading' => 'Where your gift goes', 'subheading' => 'Three programs, each run by our own team.',
                    'cards' => [
                        ['title' => 'School kits', 'text' => 'Books, supplies and shoes so a child can start the school year ready to learn.'],
                        ['title' => 'Hot meals', 'text' => 'Meals served through the school term to families who need them most.'],
                        ['title' => 'Health checks', 'text' => 'Basic screening and referral, twice a year, close to home.'],
                    ],
                ]),
                $k->b('about', [
                    'eyebrow' => 'Our work', 'heading' => 'Local people, local solutions',
                    'text' => 'Hope Bridge Foundation works with community leaders, teachers and volunteers. They tell us what is needed, and we focus on getting it there without waste.',
                    'points' => ['Led by people who live in the community', 'Every program has a named coordinator', 'A report to supporters every quarter'],
                    'button_text' => 'About us', 'button_url' => '/about',
                    'image' => $k->pic('charity-about', 4, 5), 'image_alt' => 'A Black woman volunteer and a white man sorting donated supplies on tables',
                ]),
                $k->b('gallery', [
                    'center' => false, 'heading' => 'Our programs',
                    'images' => [
                        ['url' => $k->pic('charity-programme-1', 4, 3), 'alt' => 'Volunteers packing school kits on long tables', 'caption' => 'Packing school kits'],
                        ['url' => $k->pic('charity-programme-2', 4, 3), 'alt' => 'Volunteers serving hot meals to elderly residents at a community hall', 'caption' => 'Serving hot meals'],
                        ['url' => $k->pic('charity-programme-3', 4, 3), 'alt' => 'An Asian nurse taking the blood pressure of a Black woman at a community clinic', 'caption' => 'Community health checks'],
                    ],
                ]),
                $k->b('pricing', [
                    'anchor' => 'give', 'heading' => 'Choose how to give', 'subheading' => 'Every gift is acknowledged with a receipt.',
                    'plans' => [
                        ['name' => 'Give once', 'price' => '$25', 'period' => 'one time', 'features' => ['Choose a program', 'Receipt by email'], 'button_text' => 'Give once', 'button_url' => '#'],
                        ['name' => 'Give monthly', 'price' => '$10', 'period' => 'per month', 'featured' => true, 'badge' => 'Most helpful', 'features' => ['Steady support all year', 'Quarterly progress report', 'Cancel any time'], 'button_text' => 'Give monthly', 'button_url' => '#'],
                        ['name' => 'Give in kind', 'price' => 'Goods', 'features' => ['Books, clothing, food or supplies', 'We collect inside the city'], 'button_text' => 'Contact us', 'button_url' => '/contact'],
                    ],
                    'note' => 'Prefer to give by check or bank transfer? Contact us for the account details.',
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'center' => false, 'heading' => 'How we use your gift',
                    'items' => [
                        ['title' => 'You give', 'text' => 'Your gift is recorded and a receipt is sent to you.'],
                        ['title' => 'We deliver', 'text' => 'Our coordinators buy and deliver what the program needs.'],
                        ['title' => 'We report', 'text' => 'Every quarter we publish what came in and what was spent.'],
                    ],
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Questions about giving',
                    'items' => [
                        ['q' => 'Will I get a receipt?', 'a' => 'Yes. You receive a receipt by email for every gift.'],
                        ['q' => 'Can I choose which program my gift supports?', 'a' => 'Yes. When you give once you can choose a program. Monthly gifts are shared across all three.'],
                        ['q' => 'Can I stop my monthly gift?', 'a' => 'Yes. Write to us at any time and we will stop it.'],
                        ['q' => 'Can I volunteer instead?', 'a' => 'Yes. Contact us and tell us when you are free and what you can do.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Be part of what happens next', 'text' => 'A gift of any size reaches a real family.', 'button_text' => 'Give now', 'button_url' => '#give', 'button2_text' => 'Volunteer with us', 'button2_url' => '/contact']),
            ],
            [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'About us', 'heading' => 'Started by neighbors, run by neighbors',
                    'text' => "Hope Bridge Foundation began when a group of teachers and parents decided to help children arrive at school ready to learn.\n\nToday our small team and volunteers run three programs, and we publish a report for supporters every quarter.",
                    'image' => $k->pic('charity-about', 4, 5), 'image_alt' => 'A Black woman volunteer and a white man sorting donated supplies on tables',
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'What we stand for',
                    'cards' => [
                        ['title' => 'Respect', 'text' => 'We ask communities what they need before we plan.'],
                        ['title' => 'Honesty', 'text' => 'We report plainly on what worked and what did not.'],
                        ['title' => 'Care with money', 'text' => 'Gifts go to programs, and we show you how.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Join us', 'text' => 'Give, volunteer or share our work.', 'button_text' => 'Contact us', 'button_url' => '/contact']),
            ],
            [$k->contact('Contact us', 'Questions about giving, volunteering or partnerships? Write to us and we reply within two business days.', '700 Sample Road, Detroit, MI 48201', 'Office: Mon to Fri, 9am to 5pm')]
        ),
    ];

    // ----------------------------------------------------------- Community Fund
    $k = new Kit('communityfund', 'Unity Street Fund');
    $links = $k->links(['Project' => '/#project', 'Take part' => '/#take-part']);

    $out['community-fund'] = [
        'name' => 'Community Fund', 'category' => 'Giving', 'sort' => 62,
        'description' => 'Neighborhood fund for one project at a time: big headline, voting process and ways to take part.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#33475b', 'color_heading' => '#0c2a43',
            'color_accent' => '#0369a1', 'color_accent_text' => '#ffffff', 'color_accent2' => '#c2410c',
            'color_band' => '#e8f3fa', 'color_card' => '#ffffff', 'color_cta' => '#0369a1', 'color_line' => 'rgba(12, 42, 67, .18)',
            'color_footer' => '#0c2a43', 'color_footer_text' => '#bcd3e4',
            'font_heading' => "'DM Sans', system-ui, sans-serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '16px', 'width' => '1140px',
        ],
        'pages' => $k->pages(
            $k->nav($links, 'Give', '/#take-part'),
            $k->footer('A community-run fund for one project at a time, chosen by the people who live here.', $links, 'Community center, 25 Sample Street, Portland, OR 97201', 'Open meetings: first Saturday of each month'),
            [
                $k->b('hero', [
                    'eyebrow' => 'Community-run, community-chosen',
                    'heading' => 'One project. All of us.',
                    'sub' => 'Each quarter our neighbors vote on one project, we fund it together and we publish every receipt.',
                    'button_text' => 'See this quarter’s project', 'button_url' => '#project', 'button2_text' => 'How it works', 'button2_url' => '#how',
                ]),
                $k->b('about', [
                    'anchor' => 'project', 'eyebrow' => 'This quarter', 'heading' => 'A community garden for three streets',
                    'text' => 'Residents of three streets voted to turn an empty lot into a shared community garden. We update this page every Friday with what has been bought and what is left.',
                    'points' => ['Chosen by a neighborhood vote', 'Quotes shared with everyone', 'Every receipt published'],
                    'button_text' => 'Give to this project', 'button_url' => '#take-part',
                    'image' => $k->pic('communityfund-project', 4, 5), 'image_alt' => 'Neighbors building raised garden beds together on a street corner',
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'anchor' => 'how', 'center' => false, 'heading' => 'How it works',
                    'items' => [
                        ['title' => 'Propose', 'text' => 'Any resident can suggest a project with a rough cost.'],
                        ['title' => 'Vote', 'text' => 'Members vote at the open meeting and the winner is announced.'],
                        ['title' => 'Fund and report', 'text' => 'We raise the money, do the work and publish every receipt.'],
                    ],
                ]),
                $k->b('features', [
                    'anchor' => 'take-part', 'center' => false, 'heading' => 'Ways to take part',
                    'cards' => [
                        ['title' => 'Give once', 'text' => 'Contribute any amount to the current project.'],
                        ['title' => 'Give monthly', 'text' => 'A small regular gift helps us plan the next project early.'],
                        ['title' => 'Give your time', 'text' => 'Join a work day, help count votes or keep the receipts in order.'],
                    ],
                ]),
                $k->b('gallery', [
                    'center' => false, 'heading' => 'Past projects',
                    'images' => [
                        ['url' => $k->pic('communityfund-past-1', 4, 3), 'alt' => 'A repaired market stall roof with sheets of new metal', 'caption' => 'Market stall roof repair'],
                        ['url' => $k->pic('communityfund-past-2', 4, 3), 'alt' => 'Neighbors clearing a drainage channel beside a road', 'caption' => 'Drainage channel cleared'],
                        ['url' => $k->pic('communityfund-past-3', 4, 3), 'alt' => 'A newly painted community hall with a swept forecourt', 'caption' => 'Community hall repainted'],
                    ],
                ]),
                $k->b('text', [
                    'center' => false, 'heading' => 'Our promise',
                    'text' => 'Every dollar we receive is recorded and every receipt is published here. If we cannot finish a project, we tell you and ask you what to do with the money.',
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Questions neighbors ask',
                    'items' => [
                        ['q' => 'Who can vote?', 'a' => 'Anyone who lives or works in the neighborhood and has signed the members list.'],
                        ['q' => 'Who looks after the money?', 'a' => 'Three elected members, who must all sign before any payment is made.'],
                        ['q' => 'Can I see the receipts?', 'a' => 'Yes. They are published on this page and read out at every open meeting.'],
                        ['q' => 'What if we raise more than we need?', 'a' => 'The extra is kept for the next vote, or returned if givers ask.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Be part of the next project', 'text' => 'Give, vote or lend a hand on a work day.', 'button_text' => 'Contact the committee', 'button_url' => '/contact']),
            ],
            [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'About the fund', 'heading' => 'Neighbors deciding together',
                    'text' => "Unity Street Fund started when three streets pooled money to fix one problem.\n\nNow the whole neighborhood decides on a project each quarter, pays for it together and shows every receipt.",
                    'image' => $k->pic('communityfund-project', 4, 5), 'image_alt' => 'Neighbors building raised garden beds together on a street corner',
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'How we work',
                    'cards' => [
                        ['title' => 'Open', 'text' => 'Meetings are open to every resident.'],
                        ['title' => 'Fair', 'text' => 'One person, one vote, one project at a time.'],
                        ['title' => 'Accountable', 'text' => 'Every receipt is published.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Come to the next meeting', 'text' => 'We meet on the first Saturday of every month.', 'button_text' => 'Contact the committee', 'button_url' => '/contact']),
            ],
            [$k->contact('Contact the committee', 'Questions, project ideas or offers of help are welcome. We reply within two business days.', 'Community center, 25 Sample Street, Portland, OR 97201', 'Open meetings: first Saturday of each month')]
        ),
    ];

    // --------------------------------------------------------------- Creator Bio
    $k = new Kit('creatorbio', 'Zuri Creates');
    $bioLinks = [['label' => 'Shop', 'url' => '#'], ['label' => 'Watch', 'url' => '#'], ['label' => 'WhatsApp', 'url' => Kit::WA], ['label' => 'Email', 'url' => 'mailto:'.Kit::MAIL]];

    $out['creator-bio'] = [
        'name' => 'Creator Bio', 'category' => 'Link-in-Bio', 'sort' => 71,
        'description' => 'One page for social bios: profile, link tiles, products, collaboration FAQ and contact form.',
        'theme' => [
            'color_bg' => '#e9e3ff', 'color_text' => '#3a3158', 'color_heading' => '#1b1035',
            'color_accent' => '#6d28d9', 'color_accent_text' => '#ffffff', 'color_accent2' => '#ff7ab0',
            'color_band' => '#ffffff', 'color_card' => '#ffffff', 'color_cta' => '#6d28d9', 'color_line' => 'rgba(27, 16, 53, .3)',
            'color_footer' => '#1b1035', 'color_footer_text' => '#cfc6ee',
            'font_heading' => "'Space Grotesk', system-ui, sans-serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '14px', 'width' => '640px',
        ],
        'pages' => $k->onePage('Links', [
            $k->b('linktiles', [
                'heading' => '@zuricreates', 'text' => 'Creator, teacher and small-business builder. Start with a link below.',
                'image' => $k->pic('creatorbio-avatar', 1, 1), 'image_alt' => 'Portrait of a smiling Black woman creator',
                'links' => [
                    ['label' => 'Start here: free starter guide', 'text' => 'Everything I wish I knew in my first year', 'url' => '#'],
                    ['label' => 'Watch my latest video', 'url' => '#'],
                    ['label' => 'Shop my digital products', 'url' => '#products'],
                    ['label' => 'Chat with me on WhatsApp', 'url' => Kit::WA],
                    ['label' => 'Join my newsletter', 'url' => '#'],
                ],
            ]),
            $k->b('products', [
                'anchor' => 'products', 'heading' => 'My products', 'button_text' => 'Get it',
                'items' => [
                    ['name' => 'Content planner', 'tag' => 'Download', 'text' => 'A 30-day plan you can fill in.', 'price' => '$9', 'url' => '#', 'image' => $k->pic('creatorbio-product-1', 1, 1), 'image_alt' => 'A printed content planner open on a desk'],
                    ['name' => 'Video starter kit', 'tag' => 'Course', 'text' => 'Film clean videos on a phone.', 'price' => '$29', 'url' => '#', 'image' => $k->pic('creatorbio-product-2', 1, 1), 'image_alt' => 'A phone on a small tripod with a ring light'],
                    ['name' => 'Brand notes bundle', 'tag' => 'Bundle', 'text' => 'Templates and checklists.', 'price' => '$19', 'url' => '#', 'image' => $k->pic('creatorbio-product-3', 1, 1), 'image_alt' => 'A stack of colorful notebooks and pens'],
                ],
            ]),
            $k->b('faq', [
                'heading' => 'Work with me',
                'items' => [
                    ['q' => 'Do you take brand collaborations?', 'a' => 'Yes. Send your brief and budget using the form below.'],
                    ['q' => 'Do you offer one-to-one coaching?', 'a' => 'Yes. I take a small number of clients each month. Message me on WhatsApp.'],
                    ['q' => 'Where do I find your downloads?', 'a' => 'Every product link is above. You receive the file by email after payment.'],
                ],
            ]),
            $k->b('contact', [
                'heading' => 'Say hello', 'subheading' => 'Collaborations, questions or just a hello.',
                'email' => Kit::MAIL, 'whatsapp' => Kit::WA, 'form' => true,
            ]),
            $k->footer('Creator, teacher and small-business builder. Links, products and contact details on this page.', $bioLinks, 'Based in Atlanta, Georgia', 'Replies: Mon to Fri, 9am to 5pm'),
        ]),
    ];

    // ------------------------------------------------------------------ Shop Bio
    $k = new Kit('shopbio', 'Mama Nkechi Foods');
    $shopLinks = [['label' => 'Full store', 'url' => '#'], ['label' => 'Order on WhatsApp', 'url' => Kit::WA], ['label' => 'Delivery info', 'url' => '#delivery'], ['label' => 'Email', 'url' => 'mailto:'.Kit::MAIL]];

    $out['shop-bio'] = [
        'name' => 'Shop Bio', 'category' => 'Link-in-Bio', 'sort' => 72,
        'description' => 'A mini shopfront for social bios: orange page, white shop sheet, top picks and how to order.',
        'theme' => [
            'color_bg' => '#f26a21', 'color_text' => '#44403c', 'color_heading' => '#1c1917',
            'color_accent' => '#c2410c', 'color_accent_text' => '#ffffff', 'color_accent2' => '#f26a21',
            'color_band' => '#fff1e6', 'color_card' => '#ffffff', 'color_cta' => '#c2410c', 'color_line' => 'rgba(28, 25, 23, .14)',
            'color_footer' => '#1c1917', 'color_footer_text' => '#d6d3d1',
            'font_heading' => "'Plus Jakarta Sans', system-ui, sans-serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '18px', 'width' => '560px',
        ],
        'pages' => $k->onePage('Shop', [
            $k->b('linktiles', [
                'heading' => '@mamankechifoods', 'text' => 'Pantry staples and home-cooked favorites, packed fresh and delivered across the city.',
                'image' => $k->pic('shopbio-avatar', 1, 1), 'image_alt' => 'Portrait of a smiling shop owner holding a basket of produce',
                'links' => [
                    ['label' => 'Shop the full store', 'url' => '#'],
                    ['label' => 'Order on WhatsApp', 'url' => Kit::WA],
                    ['label' => 'Delivery areas and fees', 'url' => '#delivery'],
                    ['label' => 'Wholesale and events', 'url' => Kit::WA],
                ],
            ]),
            $k->b('products', [
                'heading' => 'Top picks', 'button_text' => 'Order',
                'items' => [
                    ['name' => 'Jollof spice mix', 'tag' => 'Pantry', 'price' => '$12', 'url' => Kit::WA, 'image' => $k->pic('shopbio-product-1', 1, 1), 'image_alt' => 'A jar of jollof spice mix beside fresh peppers'],
                    ['name' => 'Smoked fish, 1 lb', 'tag' => 'Fresh', 'price' => '$18', 'url' => Kit::WA, 'image' => $k->pic('shopbio-product-2', 1, 1), 'image_alt' => 'Smoked fish on a wooden board'],
                    ['name' => 'Palm oil, 1 quart', 'tag' => 'Pantry', 'price' => '$14', 'url' => Kit::WA, 'image' => $k->pic('shopbio-product-3', 1, 1), 'image_alt' => 'A bottle of red palm oil'],
                    ['name' => 'Party rice tray', 'tag' => 'Catering', 'price' => '$120', 'url' => Kit::WA, 'image' => $k->pic('shopbio-product-4', 1, 1), 'image_alt' => 'A large tray of party jollof rice'],
                ],
            ]),
            $k->b('steps', [
                'heading' => 'How to order',
                'items' => [
                    ['title' => 'Pick your items', 'text' => 'Choose from the store or send us your list.'],
                    ['title' => 'Confirm on WhatsApp', 'text' => 'We confirm stock, delivery fee and a time.'],
                    ['title' => 'Pay and receive', 'text' => 'Pay online and we deliver to your door.'],
                ],
            ]),
            $k->b('faq', [
                'anchor' => 'delivery', 'heading' => 'Delivery questions',
                'items' => [
                    ['q' => 'Where do you deliver?', 'a' => 'Across the city. The fee depends on your area and we confirm it before you pay.'],
                    ['q' => 'How long does delivery take?', 'a' => 'Most orders arrive the same day or the next day.'],
                    ['q' => 'Can I collect?', 'a' => 'Yes. Pick up from our address during opening hours.'],
                ],
            ]),
            $k->b('contact', [
                'heading' => 'Contact us', 'email' => Kit::MAIL, 'phone' => Kit::PHONE, 'whatsapp' => Kit::WA,
                'address' => '21 Sample Market Street, Houston, TX 77002', 'hours' => 'Mon to Sat, 8am to 6pm',
            ]),
            $k->footer('Pantry staples and home-cooked favorites, packed fresh and delivered across the city.', $shopLinks, '21 Sample Market Street, Houston, TX 77002', 'Mon to Sat, 8am to 6pm'),
        ]),
    ];

    return $out;
};
