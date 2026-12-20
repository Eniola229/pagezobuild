<?php

/**
 * Pre-written hooks. Every type has many versions; the engine picks one the person has not just seen.
 * Placeholders: {name} first name, {site} site name, {count} a number, {amount} money, {days} a number of days.
 * Help articles and platform newsletters/blog posts bring their own title, so they are not listed here.
 * Plain text only, no emoji. `url` is a route name or path inside the app; `cta` is the email button label.
 */
return [

    'no_site' => [
        'priority' => 80, 'icon' => 'globe', 'url' => 'app.sites.index', 'cta' => 'Create my website',
        'items' => [
            ['{name}, your website is 2 minutes away', 'Tell us what you do in one sentence and we build the whole site for you. Try it now.'],
            ['Your business has no home on the internet yet', 'Customers are searching for you right now. Give them a website to find.'],
            ['Describe it. We build it.', 'No coding, no design skills. Type what your business does and watch the site appear.'],
            ['Still thinking about a website, {name}?', 'The hardest part is starting. Pick a template and you are already halfway there.'],
            ['Your first website is free to start', 'Pick a design, change the words, press publish. That is all.'],
            ['Someone is looking for what you sell', 'Let them find you. Build your site in a few minutes.'],
        ],
    ],

    'site_unpublished' => [
        'priority' => 85, 'icon' => 'rocket', 'url' => 'app.sites.show', 'cta' => 'Publish my website',
        'items' => [
            ['{site} is ready but nobody can see it', 'It is still hidden. One click on Publish and the world can visit.'],
            ['Your website is sitting in the dark', '{site} is saved as a draft. Publish it so customers can find you.'],
            ['You did the hard part, {name}', '{site} is built. Do not leave it hidden, press Publish.'],
            ['Every hour offline is a lost customer', '{site} is not live. Publish it now and start getting visitors.'],
            ['Go live in one click', 'Your draft {site} is waiting. Take a last look, then publish.'],
        ],
    ],

    'site_offline' => [
        'priority' => 95, 'icon' => 'triangle-alert', 'url' => 'app.sites.show', 'cta' => 'Fix it now',
        'items' => [
            ['{site} is offline right now', 'Visitors cannot open your website at the moment. Open it to see why and bring it back.'],
            ['Your website went dark', '{site} is not showing to visitors. Check it and get back online fast.'],
            ['Customers are seeing a blank page', 'Your site {site} is switched off. Turn it back on in one click.'],
        ],
    ],

    'site_never_edited' => [
        'priority' => 60, 'icon' => 'wand-sparkles', 'url' => 'app.sites.show', 'cta' => 'Finish my website',
        'items' => [
            ['{site} still has the starter words', 'Swap in your own text and photos so it sounds like you.'],
            ['Make {site} yours in 5 minutes', 'Change the headline, add your photos, set your contact details.'],
            ['Your site is almost there', 'Add your logo and your own pictures. Visitors trust sites that look real.'],
        ],
    ],

    'add_product' => [
        'priority' => 75, 'icon' => 'store', 'url' => 'app.sites.products', 'cta' => 'Add a product',
        'items' => [
            ['Your shop is empty, {name}', 'Add your first product. It takes a minute and you can start selling today.'],
            ['Nothing to buy yet on {site}', 'Add a product with a photo and a price. Customers cannot buy what they cannot see.'],
            ['Your first sale starts with one product', 'Add it now, we do the checkout, payments and orders for you.'],
        ],
    ],

    'add_course' => [
        'priority' => 75, 'icon' => 'graduation-cap', 'url' => 'app.sites.courses', 'cta' => 'Create a course',
        'items' => [
            ['Turn what you know into income', 'Create your first course. Upload a video, set a price, done.'],
            ['Your students are waiting, {name}', '{site} has no course yet. Add one and open the doors.'],
            ['One lesson is all it takes to start', 'Upload a video or a PDF and publish your first course.'],
        ],
    ],

    'add_service' => [
        'priority' => 75, 'icon' => 'calendar', 'url' => 'app.sites.bookings', 'cta' => 'Add a service',
        'items' => [
            ['No one can book you yet', 'Add your first service so customers can pick a time and pay.'],
            ['Let customers book while you sleep', 'Add a service to {site} and let the calendar fill itself.'],
            ['Your calendar is wide open, {name}', 'Add what you offer, set your hours, take bookings.'],
        ],
    ],

    'connect_payments' => [
        'priority' => 82, 'icon' => 'credit-card', 'url' => 'app.sites.store-setup.edit', 'cta' => 'Connect payments',
        'items' => [
            ['You cannot get paid yet', 'Connect your payment account so money goes straight to you.'],
            ['Customers want to pay you, {name}', 'Finish the payment setup on {site}. It takes about 3 minutes.'],
            ['One step stands between you and your first payment', 'Connect Stripe or your local payment provider.'],
        ],
    ],

    'new_sale' => [
        'priority' => 100, 'icon' => 'sparkles', 'url' => 'app.sites.orders', 'cta' => 'See the order',
        'items' => [
            ['You made a sale, {name}', '{count} new paid order(s) on {site}, worth {amount}. See what was bought.'],
            ['Money in: {amount}', '{site} just got {count} new order(s). Open them and get ready to deliver.'],
            ['Ka-ching. New order on {site}', '{count} customer(s) paid you {amount}. Check the details.'],
        ],
    ],

    'orders_waiting' => [
        'priority' => 92, 'icon' => 'package', 'url' => 'app.sites.orders', 'cta' => 'Open my orders',
        'items' => [
            ['{count} order(s) are waiting for you', 'Paid orders on {site} are not marked as delivered yet. Keep your customers happy.'],
            ['Do not keep your customers waiting', '{count} paid order(s) still need to be fulfilled.'],
            ['Happy customers come back, {name}', 'Mark your {count} waiting order(s) as fulfilled so buyers know it is on the way.'],
        ],
    ],

    'new_booking' => [
        'priority' => 100, 'icon' => 'calendar', 'url' => 'app.sites.bookings', 'cta' => 'See the booking',
        'items' => [
            ['You have a new booking', '{count} new booking(s) on {site}. See who is coming and when.'],
            ['Someone booked you, {name}', '{count} new appointment(s) landed on {site}. Check your calendar.'],
            ['Your calendar just got busier', 'New booking on {site}. Open it to see the time and details.'],
        ],
    ],

    'upcoming_bookings' => [
        'priority' => 88, 'icon' => 'calendar', 'url' => 'app.sites.bookings', 'cta' => 'Open my calendar',
        'items' => [
            ['{count} booking(s) coming up soon', 'Be ready. Open your calendar and check what is next on {site}.'],
            ['Your next customer is almost here', 'You have {count} booking(s) in the next 2 days.'],
        ],
    ],

    'no_sales' => [
        'priority' => 55, 'icon' => 'megaphone', 'url' => 'app.studio', 'cta' => 'Make an ad',
        'items' => [
            ['No sales this week? Let us fix that', 'Make a scroll-stopping ad video or flyer in Marketing Studio and share it today.'],
            ['Your store needs more eyes, {name}', 'Create an ad for {site} in a minute and post it where your customers are.'],
            ['Quiet week on {site}', 'Shoppers follow ads. Make one now with the studio, no designer needed.'],
        ],
    ],

    'trial_ending' => [
        'priority' => 98, 'icon' => 'clock', 'url' => 'app.billing', 'cta' => 'Keep my plan',
        'items' => [
            ['Your trial ends in {days} day(s)', 'Keep your website, your store and everything you built. Pick a plan before it ends.'],
            ['Do not lose what you built, {name}', 'Your free trial is ending soon. Choose a plan to keep {site} online.'],
        ],
    ],

    'payment_problem' => [
        'priority' => 99, 'icon' => 'triangle-alert', 'url' => 'app.billing', 'cta' => 'Fix my payment',
        'items' => [
            ['Your last payment did not go through', 'Update your payment details so your websites stay online.'],
            ['Action needed on your plan, {name}', 'We could not renew your subscription. Fix it now to avoid being switched off.'],
        ],
    ],

    'renewal_soon' => [
        'priority' => 45, 'icon' => 'receipt', 'url' => 'app.billing', 'cta' => 'View my plan',
        'items' => [
            ['Your plan renews in {days} day(s)', 'Everything stays online. Check your plan and billing details.'],
        ],
    ],

    'upgrade' => [
        'priority' => 35, 'icon' => 'rocket', 'url' => 'app.billing', 'cta' => 'See plans',
        'items' => [
            ['Ready for more, {name}?', 'Unlock more websites, more storage and more studio credits.'],
            ['You are growing. Your plan can grow too', 'See what you get when you move up a plan.'],
        ],
    ],

    'newsletter_first' => [
        'priority' => 65, 'icon' => 'mail', 'url' => 'app.sites.newsletter', 'cta' => 'Write my first email',
        'items' => [
            ['{count} people want to hear from you', 'They signed up on {site}. Send your first newsletter and bring them back.'],
            ['Your list is waiting, {name}', 'You have {count} subscriber(s) and you have not emailed them yet.'],
        ],
    ],

    'newsletter_nudge' => [
        'priority' => 50, 'icon' => 'mail', 'url' => 'app.sites.newsletter', 'cta' => 'Send a newsletter',
        'items' => [
            ['Your subscribers have not heard from you in a while', 'A short email now keeps them close. Write one in two minutes.'],
            ['Remind them you exist', 'Send a quick update to your {count} subscribers on {site}.'],
        ],
    ],

    'new_subscribers' => [
        'priority' => 70, 'icon' => 'user-plus', 'url' => 'app.sites.newsletter', 'cta' => 'See my subscribers',
        'items' => [
            ['{count} new people joined your list', 'They asked to hear from you on {site}. Say hello while they are warm.'],
            ['Your audience is growing, {name}', '{count} new subscriber(s). Send them something worth opening.'],
        ],
    ],

    'try_studio' => [
        'priority' => 52, 'icon' => 'sparkles', 'url' => 'app.studio', 'cta' => 'Open Marketing Studio',
        'items' => [
            ['Make an ad video without a camera', 'Describe your offer and the studio makes a video ad in any size you want.'],
            ['Your flyer is one sentence away', 'Tell the studio what it is for and get a flyer in any size.'],
            ['Free credits are waiting for you, {name}', 'Use them to make ads, flyers and captions for your business.'],
            ['Stop paying a designer for every post', 'Create flyers, ads and ad copy yourself in the Marketing Studio.'],
        ],
    ],

    'credits_unused' => [
        'priority' => 48, 'icon' => 'wallet', 'url' => 'app.studio', 'cta' => 'Use my credits',
        'items' => [
            ['You still have studio credits to use', 'Do not let them go to waste. Make a flyer or an ad video now.'],
            ['{count} credits sitting idle', 'Spend them on a new ad for {site} before they reset.'],
        ],
    ],

    'unread_reviews' => [
        'priority' => 72, 'icon' => 'star', 'url' => 'app.sites.reviews', 'cta' => 'Read the reviews',
        'items' => [
            ['{count} review(s) are waiting for your OK', 'Approve them so new visitors see how happy your customers are.'],
        ],
    ],

    'come_back' => [
        'priority' => 58, 'icon' => 'heart', 'url' => 'app.dashboard', 'cta' => 'Come back and continue',
        'items' => [
            ['We saved your spot, {name}', 'Your website is exactly where you left it. Pick up in one click.'],
            ['It has been {days} days. Miss us?', 'Your dashboard has new things to look at.'],
            ['Your business does not take days off', 'Jump back in and check how {site} is doing.'],
            ['Good things happen when you show up', 'Open your dashboard and take the next small step.'],
        ],
    ],

    // Used when nothing about the person's own data stands out, so there is always something worth opening.
    'tip' => [
        'priority' => 20, 'icon' => 'sparkles', 'url' => 'app.dashboard', 'cta' => 'Try it now',
        'items' => [
            ['Did you know you can sell courses here?', 'Upload your videos and get paid every time someone enrolls.'],
            ['Tip: add your logo for instant trust', 'Sites with a logo look more real. Add yours from your website details.'],
            ['Tip: set your share image', 'Choose the picture people see when your link is shared on WhatsApp and social media.'],
            ['Your site works on phones too', 'Most visitors come from a phone. Open your site on yours and take a look.'],
            ['Did you know? Ads Video has no size rules', 'Landscape, square, tall, or an exact size. You choose.'],
            ['Share your site link today', 'Put it in your WhatsApp bio, Instagram bio and email signature.'],
            ['A small update beats a perfect plan', 'Change one headline on your website today and see how it feels.'],
            ['Collect emails, own your audience', 'Turn on the sign-up form and build a list that is yours.'],
            ['Tip: a clear price sells faster', 'Visitors leave when they have to ask. Put your prices on the page.'],
            ['Record a demo in your browser', 'The demo recorder shows customers exactly how your product works.'],
        ],
    ],
];
