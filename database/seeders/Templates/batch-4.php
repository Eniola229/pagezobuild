<?php

use Database\Seeders\Templates\Kit;

/**
 * Batch 4: Restaurant (Business), Bakery (Store), Barbershop and Fitness Coach (Bookings).
 * All names, people, prices and copy are sample content for the owner to replace.
 * Prices are US dollars; phone and addresses are US samples. No reviews or statistics are invented.
 */
return function (): array {
    $out = [];
    $L = fn (string $label, string $url) => ['label' => $label, 'url' => $url];

    // -------------------------------------------------------------- Restaurant
    $k = new Kit('restaurant', 'Olive and Ember');
    $links = [$L('Home', '/'), $L('Menu', '/menu'), $L('About', '/about'), $L('Reservations', '/contact')];
    $addr = '75 Sample Alley, San Francisco, CA 94110';
    $hrs = 'Tue to Thu, 5pm to 10pm; Fri and Sat, 5pm to 11pm; Sun, 4pm to 9pm; Mon, closed';
    $nav = $k->nav($links, 'Reserve a table', '/contact');
    $footer = $k->footer('Wood-fired Mediterranean cooking, natural wines and a warm room in the Mission District.', $links, $addr, $hrs);

    $out['restaurant'] = [
        'name' => 'Restaurant', 'category' => 'Business', 'sort' => 43,
        'description' => 'Restaurant: full-bleed dining photo, framed menu cards, mosaic gallery, opening hours and reservations. 4 pages.',
        'theme' => [
            'color_bg' => '#fcfcfa', 'color_text' => '#4a524d', 'color_heading' => '#13261f',
            'color_accent' => '#b4232a', 'color_accent_text' => '#ffffff', 'color_accent2' => '#8a9a5b',
            'color_band' => '#f1f2ec', 'color_card' => '#ffffff', 'color_cta' => '#13261f', 'color_line' => 'rgba(19, 38, 31, .18)',
            'color_footer' => '#13261f', 'color_footer_text' => '#b9c4bd',
            'font_heading' => "'Playfair Display', Georgia, serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '2px', 'width' => '1180px',
        ],
        'pages' => $k->site($nav, $footer, [
            'home' => ['Home', [
                $k->b('hero', [
                    'layout' => 'cover', 'eyebrow' => 'Mission District, San Francisco',
                    'heading' => 'Wood-fired cooking, shared at the table',
                    'sub' => 'Seasonal Mediterranean plates, natural wines and a warm room made for long dinners.',
                    'button_text' => 'Reserve a table', 'button_url' => '/contact', 'button2_text' => 'View the menu', 'button2_url' => '/menu',
                    'image' => $k->pic('restaurant-hero', 16, 9), 'image_alt' => 'A warmly lit dining room with set tables and an open wood-fired kitchen behind',
                ]),
                $k->b('about', [
                    'eyebrow' => 'Our kitchen', 'heading' => 'Cooked over fire, made for sharing',
                    'text' => 'We cook almost everything over wood, from charred flatbreads to whole fish. The menu follows the farmers’ market, and the plates are made to share, so you can taste more of it.',
                    'points' => ['Seasonal menu that changes often', 'Natural and small-producer wines', 'Vegetarian and gluten-free options'],
                    'button_text' => 'Our story', 'button_url' => '/about',
                    'image' => $k->pic('restaurant-about', 4, 5), 'image_alt' => 'A chef in a dark apron plating a dish at the pass',
                ]),
                $k->b('menu', [
                    'skin' => 'band', 'heading' => 'From the menu', 'subheading' => 'A taste of tonight. The full menu changes with the season.',
                    'groups' => [
                        ['title' => 'Small plates', 'items' => [
                            ['name' => 'Charred flatbread', 'text' => 'Whipped feta, honey, thyme', 'price' => '$9'],
                            ['name' => 'Grilled octopus', 'text' => 'Fingerling potatoes, paprika oil', 'price' => '$17'],
                            ['name' => 'Roasted beets', 'text' => 'Labneh, pistachio, orange', 'price' => '$13'],
                        ]],
                        ['title' => 'Mains', 'items' => [
                            ['name' => 'Wood-fired whole fish', 'text' => 'Lemon, herbs, blistered tomatoes', 'price' => '$34'],
                            ['name' => 'Lamb shoulder, for two', 'text' => 'Slow-cooked, with seasonal sides', 'price' => '$68'],
                            ['name' => 'Mushroom risotto', 'text' => 'Parmesan, parsley, lemon', 'price' => '$24'],
                        ]],
                    ],
                ]),
                $k->b('gallery', [
                    'center' => false, 'heading' => 'Inside Olive and Ember',
                    'images' => [
                        ['url' => $k->pic('restaurant-gallery-1', 1, 1), 'alt' => 'The dining room at dusk with candles on every table', 'caption' => 'The dining room'],
                        ['url' => $k->pic('restaurant-gallery-2', 1, 1), 'alt' => 'A whole grilled fish on a platter with lemon and herbs', 'caption' => 'Whole fish'],
                        ['url' => $k->pic('restaurant-gallery-3', 1, 1), 'alt' => 'Two cocktails on a bar with a citrus garnish', 'caption' => 'The bar'],
                        ['url' => $k->pic('restaurant-gallery-4', 1, 1), 'alt' => 'Flames in an open wood-fired oven', 'caption' => 'The oven'],
                        ['url' => $k->pic('restaurant-gallery-5', 1, 1), 'alt' => 'A dessert of figs and yogurt on a ceramic plate', 'caption' => 'Dessert'],
                    ],
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'Gather with us',
                    'cards' => [
                        ['title' => 'Private dining', 'text' => 'Our back room seats up to twenty-four for birthdays, dinners and team celebrations.'],
                        ['title' => 'Catering', 'text' => 'Wood-fired platters and shared plates delivered to your event.'],
                        ['title' => 'Gift cards', 'text' => 'Give an evening at the table. Cards are available in any amount.'],
                    ],
                ]),
                $k->b('hours', [
                    'skin' => 'band', 'heading' => 'Opening hours',
                    'rows' => [
                        ['day' => 'Tuesday to Thursday', 'time' => '5:00pm to 10:00pm'],
                        ['day' => 'Friday and Saturday', 'time' => '5:00pm to 11:00pm'],
                        ['day' => 'Sunday', 'time' => '4:00pm to 9:00pm'],
                        ['day' => 'Monday', 'time' => 'Closed'],
                    ],
                    'note' => 'Walk-ins are welcome at the bar every night we are open.',
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Before you visit',
                    'items' => [
                        ['q' => 'Do I need a reservation?', 'a' => 'We recommend booking, especially on Friday and Saturday. Some tables and the bar are kept for walk-ins.'],
                        ['q' => 'Do you cater for dietary needs?', 'a' => 'Yes. Tell us about allergies or dietary needs when you book and our kitchen will plan for you.'],
                        ['q' => 'Can I bring children?', 'a' => 'Of course. We have high chairs and a smaller menu for younger guests.'],
                        ['q' => 'Do you have parking?', 'a' => 'There is street parking and a public garage a short walk away.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Book your table', 'text' => 'Reserve online and tell us about any special occasion.', 'button_text' => 'Reserve a table', 'button_url' => '/contact', 'button2_text' => 'Call the restaurant', 'button2_url' => 'tel:+15550100100']),
            ]],
            'menu' => ['Menu', [
                $k->b('text', ['center' => false, 'eyebrow' => 'The menu', 'heading' => 'Dinner menu', 'text' => 'Our menu follows the seasons, so dishes change often. Please tell us about any allergies before you order.']),
                $k->b('menu', [
                    'heading' => 'Tonight',
                    'groups' => [
                        ['title' => 'Small plates', 'items' => [
                            ['name' => 'Charred flatbread', 'text' => 'Whipped feta, honey, thyme', 'price' => '$9'],
                            ['name' => 'Marinated olives', 'text' => 'Citrus, chili, rosemary', 'price' => '$7'],
                            ['name' => 'Grilled octopus', 'text' => 'Fingerling potatoes, paprika oil', 'price' => '$17'],
                            ['name' => 'Roasted beets', 'text' => 'Labneh, pistachio, orange', 'price' => '$13'],
                        ]],
                        ['title' => 'Mains', 'items' => [
                            ['name' => 'Wood-fired whole fish', 'text' => 'Lemon, herbs, blistered tomatoes', 'price' => '$34'],
                            ['name' => 'Lamb shoulder, for two', 'text' => 'Slow-cooked, with seasonal sides', 'price' => '$68'],
                            ['name' => 'Mushroom risotto', 'text' => 'Parmesan, parsley, lemon', 'price' => '$24'],
                            ['name' => 'Spiced chicken', 'text' => 'Yogurt, harissa, flatbread', 'price' => '$27'],
                        ]],
                        ['title' => 'Desserts', 'items' => [
                            ['name' => 'Honey and fig yogurt', 'price' => '$10'],
                            ['name' => 'Dark chocolate pot', 'text' => 'Olive oil, sea salt', 'price' => '$11'],
                            ['name' => 'Orange blossom cake', 'price' => '$9'],
                        ]],
                        ['title' => 'Drinks', 'items' => [
                            ['name' => 'Natural wine, by the glass', 'price' => '$13'],
                            ['name' => 'Craft cocktails', 'price' => '$15'],
                            ['name' => 'Local draft beer', 'price' => '$8'],
                            ['name' => 'Sparkling lemonade', 'price' => '$5'],
                        ]],
                    ],
                ]),
                $k->b('features', [
                    'skin' => 'band', 'center' => false, 'heading' => 'Good to know',
                    'cards' => [
                        ['title' => 'Allergies', 'text' => 'Tell us about any allergy and we will guide you through the menu.'],
                        ['title' => 'Dietary needs', 'text' => 'Many dishes are vegetarian or gluten-free. Ask your server.'],
                        ['title' => 'Corkage', 'text' => 'Bring a special bottle for a $25 corkage fee.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Hungry yet?', 'text' => 'Reserve your table and we will look after the rest.', 'button_text' => 'Reserve a table', 'button_url' => '/contact']),
            ]],
            'about' => ['About', [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'Our story', 'heading' => 'A neighborhood kitchen with an open fire',
                    'text' => "Olive and Ember opened with a simple idea: cook honestly, over fire, with ingredients from people we know.\n\nOur chef trained in Mediterranean kitchens and brought home a love of shared plates, good olive oil and long dinners. We hope the room feels like a friend’s home with a very good kitchen.",
                    'image' => $k->pic('restaurant-about', 4, 5), 'image_alt' => 'A chef in a dark apron plating a dish at the pass',
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'What we care about',
                    'cards' => [
                        ['title' => 'Local producers', 'text' => 'We buy from farms and fisheries we have visited.'],
                        ['title' => 'Cooking with fire', 'text' => 'Wood adds flavor that no stove can.'],
                        ['title' => 'Generous hospitality', 'text' => 'Everyone who comes through the door is a guest.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Come and eat with us', 'text' => 'We would love to see you.', 'button_text' => 'Reserve a table', 'button_url' => '/contact']),
            ]],
            'contact' => ['Reservations', [
                $k->contact('Reservations and enquiries', 'Book a table, ask about private dining or tell us about an allergy. We reply within one business day.', $addr, $hrs),
            ]],
        ]),
    ];

    // ------------------------------------------------------------------ Bakery
    $k = new Kit('bakery', 'Rise and Crumb Bakery');
    $links = [$L('Home', '/'), $L('Shop', '/shop'), $L('Custom cakes', '/cakes'), $L('About', '/about'), $L('Contact', '/contact')];
    $addr = '18 Sample Lane, Philadelphia, PA 19103';
    $hrs = 'Tue to Sat, 6:30am to 4pm; Sun, 7am to 2pm; Mon, closed';
    $nav = $k->nav($links, 'Order online', '/shop');
    $footer = $k->footer('A neighborhood bakery making bread, pastries and custom cakes by hand every morning.', $links, $addr, $hrs);

    $out['bakery'] = [
        'name' => 'Bakery', 'category' => 'Store', 'sort' => 33,
        'description' => 'Neighborhood bakery: round product pictures, live online shop, custom cake sizes and ordering steps. 5 pages.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#5a463f', 'color_heading' => '#3b2420',
            'color_accent' => '#6b3e26', 'color_accent_text' => '#ffffff', 'color_accent2' => '#f6a56b',
            'color_band' => '#e9f3e1', 'color_card' => '#ffffff', 'color_cta' => '#6b3e26', 'color_line' => 'rgba(59, 36, 32, .16)',
            'color_footer' => '#3b2420', 'color_footer_text' => '#e5d6cf',
            'font_heading' => "'Fraunces', Georgia, serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '22px', 'width' => '1160px',
        ],
        'pages' => $k->site($nav, $footer, [
            'home' => ['Home', [
                $k->b('hero', [
                    'variant' => 'bakery', 'eyebrow' => 'Baked fresh every morning',
                    'heading' => 'Bread, pastries and cakes made by hand',
                    'sub' => 'Order for pickup or delivery, or stop by early for a warm croissant. Everything is baked in small batches.',
                    'button_text' => 'Order online', 'button_url' => '/shop', 'button2_text' => 'Custom cakes', 'button2_url' => '/cakes',
                    'note' => 'Pickup from 7am, Tuesday to Sunday.',
                    'image' => $k->pic('bakery-hero', 1, 1), 'image_alt' => 'A wooden board of fresh croissants and a sourdough loaf in warm morning light',
                ]),
                $k->b('products', [
                    'center' => true, 'heading' => 'Today’s favorites', 'button_text' => 'Order',
                    'items' => [
                        ['name' => 'Butter croissant', 'price' => '$4.25', 'url' => '/shop', 'image' => $k->pic('bakery-product-1', 1, 1), 'image_alt' => 'A golden butter croissant on a plain background'],
                        ['name' => 'Country sourdough', 'price' => '$9.00', 'url' => '/shop', 'image' => $k->pic('bakery-product-2', 1, 1), 'image_alt' => 'A round country sourdough loaf with a scored crust'],
                        ['name' => 'Cinnamon roll', 'price' => '$4.75', 'url' => '/shop', 'image' => $k->pic('bakery-product-3', 1, 1), 'image_alt' => 'A glazed cinnamon roll on a plain background'],
                        ['name' => 'Lemon tart', 'price' => '$6.50', 'url' => '/shop', 'image' => $k->pic('bakery-product-4', 1, 1), 'image_alt' => 'A glossy lemon tart with a crisp pastry shell'],
                    ],
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'Order for any occasion',
                    'cards' => [
                        ['title' => 'Custom cakes', 'text' => 'Birthdays, weddings and celebrations. Choose your flavors and design.'],
                        ['title' => 'Catering boxes', 'text' => 'Pastry and sandwich boxes for meetings, brunches and events.'],
                        ['title' => 'Weekly bread', 'text' => 'Fresh loaves ready for pickup every week, without remembering to order.'],
                    ],
                ]),
                $k->b('about', [
                    'eyebrow' => 'Our bakery', 'heading' => 'Baked before sunrise',
                    'text' => 'Our bakers start at 3am so that your bread is warm when the doors open. We use real butter, slow-fermented dough and flour from a mill we know.',
                    'points' => ['Slow-fermented dough', 'Real butter and local flour', 'Small batches, baked all morning'],
                    'button_text' => 'Meet the bakers', 'button_url' => '/about',
                    'image' => $k->pic('bakery-about', 4, 5), 'image_alt' => 'A Black male baker pulling a tray of loaves from a bakery oven',
                ]),
                $k->b('gallery', [
                    'center' => false, 'heading' => 'Fresh from the oven',
                    'images' => [
                        ['url' => $k->pic('bakery-gallery-1', 1, 1), 'alt' => 'Rows of golden baguettes on a baking tray', 'caption' => 'Baguettes at 7am'],
                        ['url' => $k->pic('bakery-gallery-2', 1, 1), 'alt' => 'A tray of assorted pastries with powdered sugar', 'caption' => 'Pastry case'],
                        ['url' => $k->pic('bakery-gallery-3', 1, 1), 'alt' => 'A two-layer berry cake on a cake stand', 'caption' => 'Berry celebration cake'],
                    ],
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'center' => false, 'heading' => 'Order a custom cake',
                    'items' => [
                        ['title' => 'Tell us the plan', 'text' => 'Date, size, flavors and any design ideas.'],
                        ['title' => 'Get a quote', 'text' => 'We reply with a price and a tasting option.'],
                        ['title' => 'Pay a deposit', 'text' => 'A small deposit reserves your date.'],
                        ['title' => 'Pick it up', 'text' => 'Collect your cake or have it delivered.'],
                    ],
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Questions',
                    'items' => [
                        ['q' => 'How far ahead should I order a cake?', 'a' => 'Please order at least one week ahead, and earlier for weddings and busy holidays.'],
                        ['q' => 'Do you have gluten-free or vegan options?', 'a' => 'Yes, on request. We bake in a kitchen that handles wheat, so we cannot guarantee allergen-free items.'],
                        ['q' => 'Do you deliver?', 'a' => 'Yes. Delivery is available within the city for orders over $40.'],
                        ['q' => 'Can I order same-day?', 'a' => 'Yes, for items shown as available in the shop until 2pm.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Treat yourself today', 'text' => 'Order online and pick up fresh from the oven.', 'button_text' => 'Order online', 'button_url' => '/shop', 'button2_text' => 'Order a cake', 'button2_url' => '/cakes']),
            ]],
            'shop' => ['Shop', [
                $k->b('text', ['center' => false, 'eyebrow' => 'Shop', 'heading' => 'Order online', 'text' => 'Choose your pastries and breads for pickup or delivery. Your products, prices and availability appear here automatically.']),
                $k->b('store', ['limit' => 24, 'layout' => 'grid', 'buy_label' => 'Add to order']),
                $k->b('cta', ['heading' => 'Planning something big?', 'text' => 'Ask about catering boxes and custom cakes.', 'button_text' => 'Contact us', 'button_url' => '/contact']),
            ]],
            'cakes' => ['Custom cakes', [
                $k->b('about', [
                    'eyebrow' => 'Custom cakes', 'heading' => 'A cake made for your day',
                    'text' => 'Choose a size, pick your flavors and tell us what you imagine. We will design a cake that tastes as good as it looks.',
                    'points' => ['Vanilla, chocolate, lemon, red velvet and more', 'Buttercream and fondant finishes', 'Tastings available for wedding cakes'],
                    'image' => $k->pic('bakery-cake', 4, 5), 'image_alt' => 'A tall buttercream cake decorated with fresh flowers',
                ]),
                $k->b('pricing', [
                    'heading' => 'Cake sizes', 'subheading' => 'Starting prices. Final prices depend on design.',
                    'plans' => [
                        ['name' => '6 inch', 'price' => '$48', 'period' => 'serves 8', 'features' => ['One flavor', 'Simple buttercream finish'], 'button_text' => 'Ask for a quote', 'button_url' => '/contact'],
                        ['name' => '8 inch', 'price' => '$68', 'period' => 'serves 14', 'featured' => true, 'badge' => 'Most ordered', 'features' => ['Up to two flavors', 'Custom message or design'], 'button_text' => 'Ask for a quote', 'button_url' => '/contact'],
                        ['name' => 'Tiered', 'price' => '$180', 'period' => 'from', 'features' => ['Two or more tiers', 'Wedding and event cakes', 'Tasting available'], 'button_text' => 'Ask for a quote', 'button_url' => '/contact'],
                    ],
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'center' => false, 'heading' => 'How ordering works',
                    'items' => [
                        ['title' => 'Send your idea', 'text' => 'Use the contact form with your date and size.'],
                        ['title' => 'Confirm the design', 'text' => 'We agree flavors, decoration and price.'],
                        ['title' => 'Reserve your date', 'text' => 'A 30 percent deposit secures your cake.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Order your cake', 'text' => 'Tell us the date and size and we will take it from there.', 'button_text' => 'Ask for a quote', 'button_url' => '/contact']),
            ]],
            'about' => ['About', [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'Our story', 'heading' => 'Started with one oven and a lot of flour',
                    'text' => "Rise and Crumb began in a home kitchen, baking bread for neighbors on weekends. Today we are a team of bakers in a small shop on the corner, still making everything by hand.\n\nWe love simple recipes done well: good butter, patient dough and a hot oven.",
                    'image' => $k->pic('bakery-about', 4, 5), 'image_alt' => 'A Black male baker pulling a tray of loaves from a bakery oven',
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'What we believe',
                    'cards' => [
                        ['title' => 'Real ingredients', 'text' => 'Butter, flour, eggs and time. Nothing else needed.'],
                        ['title' => 'Made by hand', 'text' => 'Every loaf and pastry is shaped by a baker.'],
                        ['title' => 'Good for the neighborhood', 'text' => 'We donate unsold bread at the end of each day.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Come in and say hello', 'text' => 'We are open every day but Monday.', 'button_text' => 'Order online', 'button_url' => '/shop']),
            ]],
            'contact' => ['Contact', [
                $k->contact('Say hello', 'Questions about orders, catering or custom cakes? Write to us and we reply within one business day.', $addr, $hrs),
            ]],
        ]),
    ];

    // -------------------------------------------------------------- Barbershop
    $k = new Kit('barbershop', 'Ironwood Barbers');
    $links = [$L('Home', '/'), $L('Services', '/services'), $L('Barbers', '/barbers'), $L('Book', '/book'), $L('Contact', '/contact')];
    $addr = '640 Sample Avenue, Kansas City, MO 64105';
    $hrs = 'Mon to Wed, 9am to 6pm; Thu, 9am to 8pm; Fri, 9am to 7pm; Sat, 8am to 5pm; Sun, closed';
    $nav = $k->nav($links, 'Book now', '/book');
    $footer = $k->footer('Classic cuts, sharp fades and hot-towel shaves from barbers who take their time.', $links, $addr, $hrs);

    $out['barbershop'] = [
        'name' => 'Barbershop', 'category' => 'Bookings', 'sort' => 23,
        'description' => 'Barbershop: barber-pole stripe edges, condensed capitals, price list, barbers and live booking. 5 pages.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#44505f', 'color_heading' => '#12233d',
            'color_accent' => '#c8102e', 'color_accent_text' => '#ffffff', 'color_accent2' => '#12233d',
            'color_band' => '#f1f3f6', 'color_card' => '#ffffff', 'color_cta' => '#12233d', 'color_line' => 'rgba(18, 35, 61, .18)',
            'color_footer' => '#0c1a2e', 'color_footer_text' => '#b6c0cf',
            'font_heading' => "'Oswald', Impact, sans-serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '2px', 'width' => '1180px',
        ],
        'pages' => $k->site($nav, $footer, [
            'home' => ['Home', [
                $k->b('hero', [
                    'layout' => 'cover', 'eyebrow' => 'Barbers since day one',
                    'heading' => 'Sharp cuts. Clean shaves. No rush.',
                    'sub' => 'Classic cuts, modern fades and hot-towel shaves. Book a chair online or walk in on weekdays.',
                    'button_text' => 'Book a chair', 'button_url' => '/book', 'button2_text' => 'See prices', 'button2_url' => '/services',
                    'image' => $k->pic('barber-hero', 16, 9), 'image_alt' => 'A barber giving a fade haircut in a classic barbershop with leather chairs',
                ]),
                $k->b('features', [
                    'skin' => 'strip', 'center' => false,
                    'cards' => [
                        ['title' => 'Walk-ins welcome', 'text' => 'Monday to Friday, no appointment needed.'],
                        ['title' => 'Open late Thursday', 'text' => 'Chairs stay open until 8pm.'],
                        ['title' => 'Hot-towel shaves', 'text' => 'A classic straight-razor shave.'],
                    ],
                ]),
                $k->b('menu', [
                    'center' => false, 'heading' => 'Services and prices',
                    'groups' => [
                        ['title' => 'Haircuts', 'items' => [
                            ['name' => 'Classic cut', 'text' => 'Scissors and clippers, finished with a hot towel', 'price' => '$32'],
                            ['name' => 'Skin fade', 'text' => 'Tight blend, clean line-up', 'price' => '$35'],
                            ['name' => 'Kids cut', 'text' => 'Under 12', 'price' => '$24'],
                        ]],
                        ['title' => 'Beard and shave', 'items' => [
                            ['name' => 'Beard trim', 'price' => '$20'],
                            ['name' => 'Hot-towel shave', 'price' => '$38'],
                            ['name' => 'Cut and beard', 'price' => '$50'],
                        ]],
                    ],
                ]),
                $k->b('features', [
                    'skin' => 'people', 'center' => false, 'heading' => 'Meet the barbers',
                    'cards' => [
                        ['title' => 'Marcus Reed', 'text' => 'Fades and line-ups', 'image' => $k->pic('barber-team-1', 4, 5), 'image_alt' => 'Portrait of a Black barber with a trimmed beard'],
                        ['title' => 'Tony Nguyen', 'text' => 'Classic cuts and razor shaves', 'image' => $k->pic('barber-team-2', 4, 5), 'image_alt' => 'Portrait of an Asian barber in a dark apron'],
                        ['title' => 'Jack Sullivan', 'text' => 'Beards and long hair', 'image' => $k->pic('barber-team-3', 4, 5), 'image_alt' => 'Portrait of a white barber with tattooed forearms'],
                    ],
                ]),
                $k->b('gallery', [
                    'center' => false, 'heading' => 'Recent cuts',
                    'images' => [
                        ['url' => $k->pic('barber-gallery-1', 1, 1), 'alt' => 'A clean skin fade seen from the side', 'caption' => 'Skin fade'],
                        ['url' => $k->pic('barber-gallery-2', 1, 1), 'alt' => 'A classic side-parted cut with a sharp part', 'caption' => 'Classic side part'],
                        ['url' => $k->pic('barber-gallery-3', 1, 1), 'alt' => 'A full beard freshly trimmed and shaped', 'caption' => 'Beard shape-up'],
                        ['url' => $k->pic('barber-gallery-4', 1, 1), 'alt' => 'A barber applying a hot towel to a client', 'caption' => 'Hot-towel shave'],
                    ],
                ]),
                $k->b('hours', [
                    'skin' => 'band', 'heading' => 'Opening hours',
                    'rows' => [
                        ['day' => 'Monday to Wednesday', 'time' => '9:00am to 6:00pm'],
                        ['day' => 'Thursday', 'time' => '9:00am to 8:00pm'],
                        ['day' => 'Friday', 'time' => '9:00am to 7:00pm'],
                        ['day' => 'Saturday', 'time' => '8:00am to 5:00pm'],
                        ['day' => 'Sunday', 'time' => 'Closed'],
                    ],
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Questions',
                    'items' => [
                        ['q' => 'Do I need an appointment?', 'a' => 'No. Walk-ins are welcome Monday to Friday, but booking guarantees your chair.'],
                        ['q' => 'How long does a haircut take?', 'a' => 'A cut usually takes 30 to 40 minutes. A cut and beard trim takes about an hour.'],
                        ['q' => 'What payment do you accept?', 'a' => 'Cards, cash and mobile payments. Tips are always appreciated.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Your chair is waiting', 'text' => 'Book online in under a minute.', 'button_text' => 'Book a chair', 'button_url' => '/book', 'button2_text' => 'Call the shop', 'button2_url' => 'tel:+15550100100']),
            ]],
            'services' => ['Services', [
                $k->b('text', ['center' => false, 'eyebrow' => 'Services', 'heading' => 'Prices at Ironwood', 'text' => 'Every cut includes a consultation and a hot-towel finish. Tell your barber what you like and they will take care of the rest.']),
                $k->b('menu', [
                    'center' => false, 'heading' => 'Price list',
                    'groups' => [
                        ['title' => 'Haircuts', 'items' => [
                            ['name' => 'Classic cut', 'price' => '$32'],
                            ['name' => 'Skin fade', 'price' => '$35'],
                            ['name' => 'Kids cut (under 12)', 'price' => '$24'],
                            ['name' => 'Senior cut (65 and over)', 'price' => '$26'],
                        ]],
                        ['title' => 'Beard and shave', 'items' => [
                            ['name' => 'Beard trim', 'price' => '$20'],
                            ['name' => 'Hot-towel shave', 'price' => '$38'],
                            ['name' => 'Cut and beard', 'price' => '$50'],
                            ['name' => 'Cut and shave', 'price' => '$65'],
                        ]],
                        ['title' => 'Extras', 'items' => [
                            ['name' => 'Eyebrow trim', 'price' => '$8'],
                            ['name' => 'Hair color blend', 'price' => '$30'],
                            ['name' => 'Scalp treatment', 'price' => '$15'],
                        ]],
                    ],
                ]),
                $k->b('features', [
                    'skin' => 'band', 'center' => false, 'heading' => 'What to expect',
                    'cards' => [
                        ['title' => 'A short chat', 'text' => 'Tell us what you want and we will suggest what works for you.'],
                        ['title' => 'Your cut', 'text' => 'We take our time and check the result with you.'],
                        ['title' => 'The finish', 'text' => 'A hot towel, a neck shave and styling advice.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Ready for a fresh cut?', 'text' => 'Pick a barber and a time.', 'button_text' => 'Book a chair', 'button_url' => '/book']),
            ]],
            'barbers' => ['Barbers', [
                $k->b('features', [
                    'skin' => 'people', 'center' => false, 'eyebrow' => 'The team', 'heading' => 'Your barbers',
                    'cards' => [
                        ['title' => 'Marcus Reed', 'text' => 'Marcus is known for fades and sharp line-ups, and loves helping clients find a cut that suits them.', 'image' => $k->pic('barber-team-1', 4, 5), 'image_alt' => 'Portrait of a Black barber with a trimmed beard'],
                        ['title' => 'Tony Nguyen', 'text' => 'Tony specializes in classic cuts and straight-razor shaves with a calm, careful hand.', 'image' => $k->pic('barber-team-2', 4, 5), 'image_alt' => 'Portrait of an Asian barber in a dark apron'],
                        ['title' => 'Jack Sullivan', 'text' => 'Jack looks after beards and longer hair, and keeps the shop running smoothly.', 'image' => $k->pic('barber-team-3', 4, 5), 'image_alt' => 'Portrait of a white barber with tattooed forearms'],
                    ],
                ]),
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'The shop', 'heading' => 'A proper barbershop',
                    'text' => "Ironwood Barbers is a three-chair shop with leather seats, good music and no rush.\n\nWe built it for people who want a good cut from someone who listens, and a place to sit for half an hour.",
                    'image' => $k->pic('barber-shop', 5, 4), 'image_alt' => 'The inside of a classic barbershop with three leather chairs and mirrors',
                ]),
                $k->b('cta', ['heading' => 'Sit in our chair', 'text' => 'Book online or walk in.', 'button_text' => 'Book a chair', 'button_url' => '/book']),
            ]],
            'book' => ['Book', [
                $k->b('text', ['center' => false, 'eyebrow' => 'Book online', 'heading' => 'Book a chair', 'text' => 'Choose a service, a day and a time. We will send you a confirmation by email.']),
                $k->b('booking', ['intro' => 'Pick a service, a day and a time.', 'note' => 'You will get a confirmation by email.']),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Booking questions',
                    'items' => [
                        ['q' => 'Can I change my booking?', 'a' => 'Yes. Message us at least two hours before and we will move it.'],
                        ['q' => 'What if I am running late?', 'a' => 'Call us. We will hold your chair for up to ten minutes.'],
                        ['q' => 'Can I choose my barber?', 'a' => 'Yes. Pick a barber when you choose your time.'],
                    ],
                ]),
            ]],
            'contact' => ['Contact', [
                $k->contact('Find the shop', 'Questions about services or availability? Call, write or just stop by.', $addr, $hrs),
            ]],
        ]),
    ];

    // ----------------------------------------------------------- Fitness Coach
    $k = new Kit('forge', 'Forge Strength Coaching');
    $links = [$L('Home', '/'), $L('Programs', '/programs'), $L('Pricing', '/pricing'), $L('About', '/about'), $L('Contact', '/contact')];
    $addr = '2200 Sample Way, Phoenix, AZ 85004';
    $hrs = 'Mon to Fri, 5:30am to 8pm; Sat, 7am to 12pm; Sun, closed';
    $nav = $k->nav($links, 'Book a free consult', '/book');
    $footer = $k->footer('Strength coaching and small-group training for people who want to feel stronger for life.', $links, $addr, $hrs);

    $out['fitness-coach'] = [
        'name' => 'Fitness Coach', 'category' => 'Bookings', 'sort' => 24,
        'description' => 'Strength coach: diagonal hero, program cards, weekly classes, coaching plans and free consult booking. 6 pages.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#475467', 'color_heading' => '#0b132b',
            'color_accent' => '#2563eb', 'color_accent_text' => '#ffffff', 'color_accent2' => '#e8590c',
            'color_band' => '#eef3ff', 'color_card' => '#ffffff', 'color_cta' => '#0b132b', 'color_line' => 'rgba(11, 19, 43, .14)',
            'color_footer' => '#0b132b', 'color_footer_text' => '#b4bdd1',
            'font_heading' => "'Space Grotesk', system-ui, sans-serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '8px', 'width' => '1200px',
        ],
        'pages' => $k->site($nav, $footer, [
            'home' => ['Home', [
                $k->b('hero', [
                    'variant' => 'forge', 'eyebrow' => 'Strength coaching',
                    'heading' => 'Get strong. Stay strong.',
                    'sub' => 'Personal coaching and small-group training built around your goals, your schedule and your starting point.',
                    'button_text' => 'Book a free consult', 'button_url' => '/book', 'button2_text' => 'See programs', 'button2_url' => '/programs',
                    'image' => $k->pic('fitness-hero', 4, 5), 'image_alt' => 'A coach in a black training shirt spotting a client lifting a barbell in a bright gym',
                ]),
                $k->b('features', [
                    'skin' => 'programs', 'center' => false, 'eyebrow' => 'Programs', 'heading' => 'Train the way that suits you',
                    'cards' => [
                        ['title' => 'One-to-one coaching', 'text' => 'A plan written for you and a coach in your corner every session.', 'image' => $k->pic('fitness-program-1', 3, 2), 'image_alt' => 'A coach demonstrating a squat to a client'],
                        ['title' => 'Small-group training', 'text' => 'Up to six people, one coach and a program that keeps you moving.', 'image' => $k->pic('fitness-program-2', 3, 2), 'image_alt' => 'A small group training with kettlebells in a gym'],
                        ['title' => 'Online coaching', 'text' => 'Weekly programming and check-ins you can follow anywhere.', 'image' => $k->pic('fitness-program-3', 3, 2), 'image_alt' => 'A woman following a workout on her phone in a living room'],
                    ],
                ]),
                $k->b('steps', [
                    'center' => false, 'heading' => 'How coaching works',
                    'items' => [
                        ['title' => 'Free consult', 'text' => 'We talk about your goals, history and schedule.'],
                        ['title' => 'Your plan', 'text' => 'You get a clear plan with workouts and targets.'],
                        ['title' => 'Train with support', 'text' => 'Sessions, check-ins and changes as you improve.'],
                        ['title' => 'Keep going', 'text' => 'We review, adjust and set the next goal together.'],
                    ],
                ]),
                $k->b('about', [
                    'skin' => 'band', 'eyebrow' => 'Your coach', 'heading' => 'A coach who meets you where you are',
                    'text' => 'Sam is a certified strength coach who works with beginners, busy parents and returning athletes. The focus is simple: lift well, move well and build habits that last.',
                    'points' => ['Certified strength and conditioning coach', 'Beginners and returning athletes welcome', 'Training built around your life'],
                    'button_text' => 'About Sam', 'button_url' => '/about',
                    'image' => $k->pic('fitness-about', 4, 5), 'image_alt' => 'A smiling Black male coach holding a clipboard in a gym',
                ]),
                $k->b('hours', [
                    'heading' => 'Weekly small-group classes',
                    'rows' => [
                        ['day' => 'Strength basics', 'time' => 'Mon and Wed, 6:00am and 6:00pm'],
                        ['day' => 'Strength and conditioning', 'time' => 'Tue and Thu, 6:00am and 6:00pm'],
                        ['day' => 'Mobility and recovery', 'time' => 'Fri, 12:00pm'],
                        ['day' => 'Weekend session', 'time' => 'Sat, 8:00am'],
                    ],
                    'note' => 'Classes are capped at six people so every session gets personal attention.',
                ]),
                $k->b('pricing', [
                    'skin' => 'diag', 'heading' => 'Coaching plans', 'subheading' => 'No joining fee. Cancel any time with 30 days’ notice.',
                    'plans' => [
                        ['name' => 'Group', 'price' => '$129', 'period' => 'per month', 'features' => ['Up to 8 group classes a month', 'Program tracking', 'Community check-ins'], 'button_text' => 'Get started', 'button_url' => '/book'],
                        ['name' => 'One-to-one', 'price' => '$349', 'period' => 'per month', 'featured' => true, 'badge' => 'Most results', 'features' => ['4 private sessions a month', 'Personal program', 'Weekly check-ins'], 'button_text' => 'Get started', 'button_url' => '/book'],
                        ['name' => 'Online', 'price' => '$89', 'period' => 'per month', 'features' => ['Weekly program', 'Video form feedback', 'Monthly review call'], 'button_text' => 'Get started', 'button_url' => '/book'],
                    ],
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Questions',
                    'items' => [
                        ['q' => 'I am a beginner. Is this for me?', 'a' => 'Yes. Most of our clients start with little or no lifting experience. Sam teaches the basics first.'],
                        ['q' => 'Do I need equipment?', 'a' => 'Not for gym sessions. For online coaching, we plan around what you have at home.'],
                        ['q' => 'Can I train if I have an injury?', 'a' => 'Often yes. We will ask about your history and you should check with your doctor first.'],
                        ['q' => 'What happens in the free consult?', 'a' => 'We chat for 20 minutes about your goals and decide together whether coaching is right for you.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Start with a free consult', 'text' => 'Twenty minutes, no pressure, a clear plan.', 'button_text' => 'Book a free consult', 'button_url' => '/book', 'button2_text' => 'Call the studio', 'button2_url' => 'tel:+15550100100']),
            ]],
            'programs' => ['Programs', [
                $k->b('features', [
                    'skin' => 'programs', 'center' => false, 'eyebrow' => 'Programs', 'heading' => 'Pick the way you want to train',
                    'cards' => [
                        ['title' => 'One-to-one coaching', 'text' => 'Private sessions with a plan written for you. Best for specific goals, injuries or a busy schedule.', 'image' => $k->pic('fitness-program-1', 3, 2), 'image_alt' => 'A coach demonstrating a squat to a client'],
                        ['title' => 'Small-group training', 'text' => 'Coached sessions with up to six people. Best if you like energy, company and a regular routine.', 'image' => $k->pic('fitness-program-2', 3, 2), 'image_alt' => 'A small group training with kettlebells in a gym'],
                        ['title' => 'Online coaching', 'text' => 'A weekly program, video feedback and monthly reviews. Best if you travel or train at home.', 'image' => $k->pic('fitness-program-3', 3, 2), 'image_alt' => 'A woman following a workout on her phone in a living room'],
                    ],
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Which program is right for me?',
                    'items' => [
                        ['q' => 'I want personal attention', 'a' => 'Choose one-to-one coaching. Your coach is with you for the whole session.'],
                        ['q' => 'I like training with others', 'a' => 'Choose small-group training. You get coaching and the energy of a group.'],
                        ['q' => 'I travel a lot', 'a' => 'Choose online coaching. You can train anywhere and keep your coach.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Not sure yet?', 'text' => 'Book a free consult and we will recommend one.', 'button_text' => 'Book a free consult', 'button_url' => '/book']),
            ]],
            'pricing' => ['Pricing', [
                $k->b('pricing', [
                    'center' => false, 'eyebrow' => 'Pricing', 'heading' => 'Simple monthly plans', 'subheading' => 'No joining fee. Cancel any time with 30 days’ notice.',
                    'plans' => [
                        ['name' => 'Group', 'price' => '$129', 'period' => 'per month', 'features' => ['Up to 8 group classes a month', 'Program tracking', 'Community check-ins'], 'button_text' => 'Get started', 'button_url' => '/book'],
                        ['name' => 'One-to-one', 'price' => '$349', 'period' => 'per month', 'featured' => true, 'badge' => 'Most results', 'features' => ['4 private sessions a month', 'Personal program', 'Weekly check-ins'], 'button_text' => 'Get started', 'button_url' => '/book'],
                        ['name' => 'Online', 'price' => '$89', 'period' => 'per month', 'features' => ['Weekly program', 'Video form feedback', 'Monthly review call'], 'button_text' => 'Get started', 'button_url' => '/book'],
                    ],
                    'note' => 'Single sessions and class passes are available. Ask us when you book.',
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Pricing questions',
                    'items' => [
                        ['q' => 'Is there a contract?', 'a' => 'No. Plans renew monthly and you can cancel with 30 days’ notice.'],
                        ['q' => 'Can I pause my plan?', 'a' => 'Yes. You can pause for up to two months a year for travel or injury.'],
                        ['q' => 'Do you offer a trial?', 'a' => 'Your first consult is free, and your first class is half price.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Find your plan', 'text' => 'Book a free consult and we will help you choose.', 'button_text' => 'Book a free consult', 'button_url' => '/book']),
            ]],
            'about' => ['About', [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'About Sam', 'heading' => 'Strength is for everyone',
                    'text' => "Forge started with a simple belief: getting stronger should not be intimidating.\n\nSam coaches beginners, parents, desk workers and returning athletes, and builds every plan around real life. Sessions are friendly, focused and never about shame.",
                    'image' => $k->pic('fitness-about', 4, 5), 'image_alt' => 'A smiling Black male coach holding a clipboard in a gym',
                ]),
                $k->b('features', [
                    'skin' => 'diag', 'center' => false, 'heading' => 'What we stand for',
                    'cards' => [
                        ['title' => 'Technique first', 'text' => 'Good form keeps you training for years.'],
                        ['title' => 'Progress you can see', 'text' => 'We track what matters and celebrate small wins.'],
                        ['title' => 'Habits, not hacks', 'text' => 'Simple routines you can keep.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Meet your coach', 'text' => 'Start with a free consult.', 'button_text' => 'Book a free consult', 'button_url' => '/book']),
            ]],
            'book' => ['Book a consult', [
                $k->b('text', ['center' => false, 'eyebrow' => 'Free consult', 'heading' => 'Book your free consult', 'text' => 'Choose a time for a 20-minute chat with Sam. We will talk about your goals and what a plan could look like.']),
                $k->b('booking', ['intro' => 'Pick a service, a day and a time.', 'note' => 'You will get a confirmation by email.']),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Before you book',
                    'items' => [
                        ['q' => 'Is the consult really free?', 'a' => 'Yes. There is no charge and no obligation.'],
                        ['q' => 'What should I wear?', 'a' => 'Comfortable clothes. You do not need to train during the consult.'],
                        ['q' => 'Can we do it by video?', 'a' => 'Yes. Choose the video option when you book.'],
                    ],
                ]),
            ]],
            'contact' => ['Contact', [
                $k->contact('Get in touch', 'Questions about programs, pricing or schedules? Write to us and we reply within one business day.', $addr, $hrs),
            ]],
        ]),
    ];

    return $out;
};
