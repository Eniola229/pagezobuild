<?php

/*
| All words on the public marketing pages. Plain, direct, no invented numbers or reviews.
| Pages and the llms.txt files for AI crawlers are both made from this one file.
*/
return [
    'hero' => [
        'chip' => 'Free to start. No card needed.',
        'title' => 'Type what you do. Get your website.',
        'em' => 'Get your website.',
        'sub' => 'Pagezo builds a website for your business in about 2 minutes. Sell your things, take bookings or teach online. No coding. No stress.',
        'prompt' => 'Example: I bake cakes and I want people to order online',
        'cta' => 'Build my website',
        'pip' => 'Start here!',
        'promises' => ['No coding', 'Free plan', 'Cancel any time'],
        'ideas' => [
            ['I sell things', 'I sell clothes and I want people to order online'],
            ['I teach a class', 'I teach a class and I want students to pay and learn online'],
            ['I take bookings', 'I do hair and I want clients to book a time with me'],
            ['I run a charity or church', 'I run a charity and I want people to give online'],
            ['I show my work', 'I am a designer and I want to show my work and get clients'],
        ],
        'examples' => [
            'Example: I bake cakes and I want people to order online',
            'Example: I am a tutor and I want to sell my course',
            'Example: I run a barber shop and I want clients to book',
        ],
    ],

    'simple' => 'Pagezo makes a <mark>website for your business</mark>, so people can <mark>find you</mark>, <mark>buy from you</mark> and <mark>book you</mark>. You type. We build.',

    'audience' => ['Shops and sellers', 'Tutors and coaches', 'Salons and barbers', 'Churches and charities', 'Designers and creators', 'Bakers and cooks', 'Clinics and consultants', 'Photographers'],

    'showcase' => [
        ['Scholar', 'For course creators'], ['Salon and Spa', 'For beauty and wellness'], ['Boutique', 'For fashion stores'],
        ['Consultant', 'For advisers and coaches'], ['Digital Shelf', 'For e-books and downloads'],
    ],

    'panels' => [
        [
            'slug' => 'courses', 'tint' => 1, 'tab' => 'Teach', 'title' => 'Teach and get paid', 'lead' => 'Put your lessons online. People pay, sign in and learn at their own speed.',
            'cards' => [
                ['Lessons that fit', 'Videos, text, PDFs and downloads, with free previews.'],
                ['Students sign in', 'Each student gets a login on your site and picks up where they stopped.'],
                ['Paid or free', 'One-off or subscription, with discounts and drip release.'],
            ],
        ],
        [
            'slug' => 'bookings', 'tint' => 2, 'tab' => 'Book', 'title' => 'Let people book you', 'lead' => 'Show your services. Clients pick a day and a time, and can pay you too.',
            'cards' => [
                ['No double bookings', 'Your hours, days off and time zones are handled for you.'],
                ['Reminders', 'Clients get an email a day and an hour before.'],
                ['Cancel and reschedule', 'Clients change their own booking inside your rules.'],
            ],
        ],
        [
            'slug' => 'store', 'tint' => 3, 'tab' => 'Sell', 'title' => 'Sell your things online', 'lead' => 'Add what you sell, set the price, and get paid straight into your own account.',
            'cards' => [
                ['Products and stock', 'Sizes, colours, stock counts and discount codes.'],
                ['Your payment account', 'Money goes to your own Bachs, Stripe or PayPal account.'],
                ['Shipping', 'Rates and labels through Shipbubble, DHL or FedEx.'],
            ],
        ],
        [
            'slug' => 'ai-studio', 'tint' => 1, 'tab' => 'Promote', 'title' => 'Get the word out with AI', 'lead' => 'Make ads, flyers and posts in a chat. Just say what you want and the AI makes it.',
            'cards' => [
                ['Ads Video', 'A video ad in any size, made from a few words. A picture is optional.'],
                ['Flyers', 'Any size you like. The AI asks what the flyer is for, then designs it.'],
                ['Ad copy and sales chat', 'Ready-to-post captions, and an AI helper that answers your buyers.'],
            ],
        ],
    ],

    'how' => [
        ['Tell us what you do', 'Type one or two sentences. Or pick a ready-made design.'],
        ['Make it yours', 'Click any word or picture to change it. Or ask the AI to do it for you.'],
        ['Press Publish', 'Your website goes on the internet with a free web address. Anyone can open it.'],
        ['Get customers', 'Make ads and flyers by chatting with the AI. Then people come to you.'],
    ],

    'faq' => [
        ['What is Pagezo?', 'Pagezo makes a website for your business. You type what you do, we build it, and you can sell, take bookings or teach on it.'],
        ['Do I need to know how to code?', 'No. You edit by clicking and typing. There is no code to write.'],
        ['Who gets the money when a customer pays?', 'You do. Customers pay straight into your own payment account. Pagezo never holds your sales money.'],
        ['What does it cost?', 'There is a Free plan, and paid plans billed monthly or yearly in US dollars. We show prices in your own currency as an estimate.'],
        ['Can I use my own domain?', 'Yes, on paid plans. Every site also gets a free address.'],
        ['What happens if I cancel?', 'You keep your plan until the end of the period you paid for, then move to the Free plan. Nothing is deleted.'],
        ['Is there a free trial?', 'Paid plans can include a free trial. A card is needed to start it, and you can cancel before it ends.'],
        ['What is the AI builder?', 'On the Pro plan you can describe a site in a chat and get a draft to edit. You can also edit by hand on every plan.'],
        ['Can buyers order through WhatsApp?', 'Yes. Every product page can offer a pre-filled WhatsApp order with the delivery fee calculated by location, next to normal online checkout.'],
        ['How do AI credits work?', 'AI features use monthly credits. Each plan has its own amount, and you can always buy more by upgrading. Credits are only counted when a request succeeds.'],
        ['Can I add my Meta or TikTok pixel?', 'Yes. Paste your tracking code once in your site settings, or per page. It only runs on your site, not on Pagezo.'],
        ['What is protected delivery?', 'Digital downloads and course files are watermarked and served through links that expire, with download limits.'],
    ],

    'features' => [
        'store' => [
            'chip' => 'Online store', 'title' => 'A store that is easy to run',
            'intro' => 'Add products, take payments into your own account, and ship or deliver. All from one place.',
            'benefits' => [['Products and variants', 'Sizes, colours, stock levels, SKUs and discounts.'], ['Your own payments', 'Connect Bachs, Stripe or PayPal. Money goes straight to you.'], ['Orders and shipping', 'Rates at checkout, labels after payment, tracking by email.']],
            'bullets' => ['Physical and digital products', 'Discount codes and sale prices', 'Guest checkout', 'Order tracking page', 'Download links for digital goods'],
        ],
        'bookings' => [
            'chip' => 'Bookings', 'title' => 'Bookings without the back and forth',
            'intro' => 'Show your services and your free times. Clients book and pay on your site.',
            'benefits' => [['Your calendar', 'Opening hours, buffers, days off and staff schedules.'], ['Right time zones', 'Clients see times in their own time zone.'], ['Paid or free', 'Take full payment, a deposit, or nothing.']],
            'bullets' => ['Reminders by email', 'Cancel and reschedule links', 'Several services and staff', 'No double bookings'],
        ],
        'courses' => [
            'chip' => 'Courses / Digital products', 'title' => 'Teach online and get paid',
            'intro' => 'Build a course from modules and lessons, or sell a digital product like an e-book or a template pack. Students and buyers log in, learn and download from your site.',
            'benefits' => [['Modules and lessons', 'Video, text, PDFs and downloads.'], ['Student accounts', 'Each student has a login on your site.'], ['Progress and certificates', 'Track completion and give a certificate.']],
            'bullets' => ['Free preview lessons', 'Drip release', 'One-time or subscription pricing', 'Discount codes'],
        ],
        'ai-builder' => [
            'chip' => 'AI builder', 'title' => 'Describe it. Get a first draft.',
            'intro' => 'Tell the AI what you are building. It asks a few questions, builds a draft from a template, and you change it by chatting.',
            'benefits' => [['Real structure', 'The draft uses the same blocks and templates you can edit by hand.'], ['Change by chat', 'Ask for a shorter hero or a new pricing section and see a preview first.'], ['You stay in control', 'Accept or undo any change from version history.']],
            'bullets' => ['On the Pro plan', 'Sample content is clearly marked, never fake reviews', 'Monthly AI credits'],
        ],
        'ai-studio' => [
            'chip' => 'AI marketing studio', 'title' => 'Your products, promoted every day',
            'intro' => 'The studio pulls products, courses and services straight from your site and turns them into posts, ads videos, flyers and a sales chat that answers buyers while you sleep.',
            'benefits' => [['Ads Video', 'Video ads in any size, made from a few words. Adding a picture is optional.'], ['Flyers', 'Flyers in any size. The AI asks what it is for, then designs it in your colours.'], ['Ad copywriter', 'Instagram captions, TikTok hooks and ad copy for any product or booking page.'], ['Smart invoices', 'Branded PDF invoices and instant payment links for custom jobs.'], ['Sales assistant', 'A chat widget trained on your catalog, booking rules and FAQs.']],
            'bullets' => ['Uses your monthly AI credits', 'You assign the AI models in the admin panel', 'Screen recorder for demo videos', 'Works for Instagram, TikTok, Facebook and print'],
        ],
        'whatsapp-orders' => [
            'chip' => 'WhatsApp orders', 'title' => 'Online checkout or WhatsApp, buyer picks',
            'intro' => 'Some buyers want to pay online and be done. Others want to talk first. Give them both, from the same product page.',
            'benefits' => [['Instant online payment', 'Bachs, Paystack, Flutterwave, Moniepoint, Stripe or PayPal, always paid into your own account.'], ['WhatsApp order', 'A pre-filled WhatsApp message with the product, quantity and delivery fee by location.'], ['Your catalogue, fast', 'Paste your Instagram link or upload product photos and the AI writes names, prices and descriptions.']],
            'bullets' => ['Delivery fee by zone', 'Discount codes work both ways', 'Order list in one dashboard', 'Works with your own WhatsApp number'],
        ],
        'digital-delivery' => [
            'chip' => 'Digital delivery', 'title' => 'Sell e-books and courses safely',
            'intro' => 'Files go out through links that expire, PDFs get watermarked with the buyer\'s email, and courses unlock on the schedule you set.',
            'benefits' => [['Expiring links', 'Short-lived signed download links with download limits.'], ['PDF watermarking', 'Every downloaded PDF is stamped with the buyer\'s details.'], ['Drip release', 'Course modules unlock day by day or after the last lesson.']],
            'bullets' => ['Student accounts on your site', 'Progress tracking and certificates', 'Free preview lessons', 'Works with one-time or subscription pricing'],
        ],
        'link-in-bio' => [
            'chip' => 'Link-in-Bio', 'title' => 'One fast page for your bio',
            'intro' => 'A mobile-first mini-storefront next to your full site: your links, top products and WhatsApp, made for Instagram and TikTok bios.',
            'benefits' => [['Loads instantly', 'A single light page your followers can open in seconds.'], ['Everything in one place', 'Links, products, WhatsApp and your latest offer.'], ['Your tracking', 'Add your own pixel to see where clicks come from.']],
            'bullets' => ['Included with your site', 'Share one short address', 'Custom tracking supported', 'No extra page to design'],
        ],
    ],

    'templates' => [
        'Courses / Digital products' => ['Scholar', 'Academy', 'Mentor', 'Cohort', 'Skillset'],
        'Bookings' => ['Appointment Pro', 'Salon and Spa', 'Consultant', 'Fit and Wellness', 'Studio'],
        'Store' => ['Shopfront', 'Boutique', 'Digital Shelf', 'Fresh Market', 'One Product'],
        'Business' => ['Corporate', 'Startup', 'Agency', 'Local Service', 'Consulting Firm'],
        'Portfolio' => ['Designer', 'Developer', 'Photographer', 'Writer', 'Personal CV'],
        'Giving' => ['Charity', 'Community Fund', 'Church Giving', 'School Appeal', 'Creator Support'],
    ],

    'menu' => [
        'Build' => [['Website builder', 'features', 'Edit with blocks'], ['AI builder', 'features/ai-builder', 'Describe it, get a draft'], ['Templates', 'templates', 'Start from a design']],
        'Sell' => [['Online store', 'features/store', 'Products and orders'], ['Bookings', 'features/bookings', 'Services and calendar'], ['Courses / Digital products', 'features/courses', 'Lessons, downloads and students'], ['WhatsApp orders', 'features/whatsapp-orders', 'Online or WhatsApp checkout'], ['Digital delivery', 'features/digital-delivery', 'Safe downloads and courses']],
        'Promote' => [['AI marketing studio', 'features/ai-studio', 'Ads Video, flyers and ad copy'], ['Link-in-Bio', 'features/link-in-bio', 'A fast page for your bio']],
        'Learn' => [['How it works', 'features', 'See what you can do'], ['Pricing', 'pricing', 'Plans and prices'], ['Help centre', 'help', 'Step-by-step guides'], ['Blog', 'blog', 'News and tips']],
    ],

    'footer' => [
        'Product' => [['Website builder', 'features'], ['AI builder', 'features/ai-builder'], ['AI marketing studio', 'features/ai-studio'], ['Pricing', 'pricing'], ['Templates', 'templates']],
        'Sell' => [['Online store', 'features/store'], ['Bookings', 'features/bookings'], ['Courses / Digital products', 'features/courses'], ['WhatsApp orders', 'features/whatsapp-orders'], ['Digital delivery', 'features/digital-delivery']],
        'Resources' => [['Blog', 'blog'], ['Help centre', 'help'], ['Contact', 'contact']],
        'Company' => [['Careers', 'careers'], ['Contact', 'contact']],
        'Legal' => [['Terms of Service', 'legal/terms-of-service'], ['Privacy Policy', 'legal/privacy-policy'], ['Cookie Policy', 'legal/cookie-policy'], ['Refund and Cancellation', 'legal/refund-and-cancellation-policy'], ['Acceptable Use', 'legal/acceptable-use-policy']],
    ],
];
