<?php

use Database\Seeders\Templates\Kit;

/**
 * Batch 1: Scholar, Academy (Courses), Consultant (Bookings), Digital Shelf (Store).
 * All names, people, prices and copy are sample content for the owner to replace.
 * No reviews and no statistics are invented.
 */
return function (): array {
    $out = [];

    // ------------------------------------------------------------------ Scholar
    $k = new Kit('scholar', 'Scholar Online');
    $links = $k->links(['Courses' => '/learn']);

    $out['scholar'] = [
        'name' => 'Scholar', 'category' => 'Courses', 'sort' => 11,
        'description' => 'Online course creator: lesson-led home page, course cards, instructor profile and student sign-in.',
        'theme' => [
            'color_bg' => '#f3f7f5', 'color_text' => '#3a4a4d', 'color_heading' => '#0f2a2e',
            'color_accent' => '#0f766e', 'color_accent_text' => '#ffffff', 'color_accent2' => '#c8a24a',
            'color_band' => '#e3eeea', 'color_card' => '#ffffff', 'color_cta' => '#0f3d3e', 'color_line' => 'rgba(15, 42, 46, .16)',
            'color_footer' => '#0f3d3e', 'color_footer_text' => '#c9dedb',
            'font_heading' => "'Fraunces', Georgia, serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '12px', 'width' => '1120px',
        ],
        'pages' => $k->pages(
            $k->nav($links, 'Start learning', '/learn'),
            $k->footer('Short, practical video courses with notes you can keep and a certificate when you finish.', $links, '120 Sample Street, Austin, TX 78701'),
            [
                $k->b('hero', [
                    'variant' => 'scholar', 'eyebrow' => 'Online courses',
                    'heading' => 'Learn a skill you can use on Monday',
                    'sub' => 'Short video lessons, notes you can download and a certificate when you finish. Study on your phone, at your own pace.',
                    'button_text' => 'Browse courses', 'button_url' => '/learn', 'button2_text' => 'How it works', 'button2_url' => '#how',
                    'points' => ['Short video lessons', 'Notes and templates to keep', 'Certificate on completion'],
                    'image' => $k->pic('scholar-hero', 4, 5), 'image_alt' => 'A student following a video lesson on a laptop at a kitchen table',
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'Everything you need to finish what you start',
                    'cards' => [
                        ['title' => 'Video lessons', 'text' => 'Each lesson is short enough to finish in one sitting, so you can fit learning around your day.'],
                        ['title' => 'Notes and templates', 'text' => 'Download the slides and worksheets for every lesson and keep them for good.'],
                        ['title' => 'A certificate', 'text' => 'Complete a course and receive a certificate with your name on it.'],
                    ],
                ]),
                $k->b('products', [
                    'center' => false, 'eyebrow' => 'Featured courses', 'heading' => 'Start with one of these', 'button_text' => 'View course',
                    'items' => [
                        ['name' => 'Excel for Small Business', 'tag' => 'Beginner', 'text' => 'Build a sales sheet, track expenses and read your own numbers.', 'price' => '$49', 'url' => '/learn', 'image' => $k->pic('scholar-course-1', 3, 2), 'image_alt' => 'A laptop with a blank spreadsheet, a calculator and a notebook'],
                        ['name' => 'Social Media Marketing Basics', 'tag' => 'Beginner', 'text' => 'Plan a month of posts and turn followers into customers.', 'price' => '$39', 'url' => '/learn', 'image' => $k->pic('scholar-course-2', 3, 2), 'image_alt' => 'A smartphone on a desk beside a ring light'],
                        ['name' => 'Bookkeeping in 30 Days', 'tag' => 'Intermediate', 'text' => 'Keep clean records, send invoices and prepare for tax season.', 'price' => '$59', 'url' => '/learn', 'image' => $k->pic('scholar-course-3', 3, 2), 'image_alt' => 'A ledger, pen and calculator on a tidy desk'],
                    ],
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'anchor' => 'how', 'center' => false, 'heading' => 'How it works',
                    'items' => [
                        ['title' => 'Choose a course', 'text' => 'Read the outline and pick the one that matches your goal.'],
                        ['title' => 'Pay securely online', 'text' => 'Checkout takes a minute and your course opens straight away.'],
                        ['title' => 'Learn at your pace', 'text' => 'Watch on any device and pick up where you stopped.'],
                        ['title' => 'Get your certificate', 'text' => 'Finish every lesson and download your certificate.'],
                    ],
                ]),
                $k->b('about', [
                    'eyebrow' => 'Your instructor', 'heading' => 'Taught by someone who does the work',
                    'text' => 'Amara teaches what she uses every day in her own business. Every lesson comes from a real project, not a textbook, and she answers student questions herself.',
                    'points' => ['Practical examples from real work', 'Questions answered by the instructor', 'Courses updated when the tools change'],
                    'button_text' => 'Read her story', 'button_url' => '/about',
                    'image' => $k->pic('scholar-instructor', 4, 5), 'image_alt' => 'The instructor smiling in a bright home office',
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Questions people ask',
                    'items' => [
                        ['q' => 'Can I watch on my phone?', 'a' => 'Yes. Every lesson works on phones, tablets and computers.'],
                        ['q' => 'How long do I have access?', 'a' => 'Once you buy a course it stays in your account, so you can return to it any time.'],
                        ['q' => 'Do I get a certificate?', 'a' => 'Yes. Finish all the lessons in a course and you can download your certificate.'],
                        ['q' => 'What if I get stuck?', 'a' => 'Send a message from the course page or write to us. We reply within one business day.'],
                    ],
                ]),
                $k->b('cta', [
                    'heading' => 'Pick a course and start today', 'text' => 'Your first lesson is a few minutes away.',
                    'button_text' => 'Browse courses', 'button_url' => '/learn', 'button2_text' => 'Ask a question', 'button2_url' => '/contact',
                ]),
            ],
            [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'Our story', 'heading' => 'Courses built from real work',
                    'text' => "We started Scholar Online because the best lessons we ever had came from people who were doing the job.\n\nEvery course is short, practical and tested with real students before it goes live. You get the notes, the templates and a place to ask questions.",
                    'image' => $k->pic('scholar-instructor', 4, 5), 'image_alt' => 'The instructor smiling in a bright home office',
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'How we teach',
                    'cards' => [
                        ['title' => 'Short lessons', 'text' => 'Ten to fifteen minutes each, with one idea per lesson.'],
                        ['title' => 'Real projects', 'text' => 'You finish every course with something you can use at work.'],
                        ['title' => 'Real answers', 'text' => 'Questions go to the instructor, not a robot.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Ready to begin?', 'text' => 'Browse the courses and pick your first one.', 'button_text' => 'Browse courses', 'button_url' => '/learn']),
            ],
            [$k->contact('Talk to us', 'Questions about a course or a payment? Write to us and we reply within one business day.', '120 Sample Street, Austin, TX 78701')]
        ),
    ];

    // ------------------------------------------------------------------ Academy
    $k = new Kit('academy', 'Brightfield Academy');
    $links = $k->links(['Fees' => '/#fees']);

    $out['academy'] = [
        'name' => 'Academy', 'category' => 'Courses', 'sort' => 12,
        'description' => 'Tutoring school: blue hero, subjects, monthly fees, class schedule and enrollment steps.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#374061', 'color_heading' => '#0b1b4d',
            'color_accent' => '#1d4ed8', 'color_accent_text' => '#ffffff', 'color_accent2' => '#facc15',
            'color_band' => '#eef3ff', 'color_card' => '#ffffff', 'color_cta' => '#1d4ed8', 'color_line' => 'rgba(11, 27, 77, .14)',
            'color_footer' => '#0b1b4d', 'color_footer_text' => '#c7d2f5',
            'font_heading' => "'DM Sans', system-ui, sans-serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '16px', 'width' => '1140px',
        ],
        'pages' => $k->pages(
            $k->nav($links, 'Enroll now', '/contact'),
            $k->footer('A small tutoring school for ages 8 to 16, with patient teachers and a progress report every month.', $links, '45 Sample Avenue, Charlotte, NC 28202', 'Mon to Fri, 8am to 6pm; Sat, 9am to 1pm'),
            [
                $k->b('hero', [
                    'variant' => 'academy', 'eyebrow' => 'Enrollment is open',
                    'heading' => 'Small classes. Patient teachers. Clear progress.',
                    'sub' => 'Mathematics, English and Science for ages 8 to 16, in classes of ten students, with a progress report every month.',
                    'button_text' => 'Enroll for this term', 'button_url' => '/contact', 'button2_text' => 'See class fees', 'button2_url' => '#fees',
                    'image' => $k->pic('academy-hero', 4, 5), 'image_alt' => 'A teacher standing beside a whiteboard in a bright classroom',
                ]),
                $k->b('features', [
                    'skin' => 'strip', 'center' => false,
                    'cards' => [
                        ['title' => 'Ages 8 to 16', 'text' => 'Classes are grouped by age and level.'],
                        ['title' => 'Ten students a class', 'text' => 'Every child gets time with the teacher.'],
                        ['title' => 'Monthly progress report', 'text' => 'Parents see what improved and what to practise.'],
                    ],
                ]),
                $k->b('features', [
                    'skin' => 'subjects', 'center' => false, 'eyebrow' => 'Subjects', 'heading' => 'What we teach',
                    'cards' => [
                        ['title' => 'Mathematics', 'text' => 'Number work, algebra and problem solving, step by step.'],
                        ['title' => 'English', 'text' => 'Reading, writing and speaking with confidence.'],
                        ['title' => 'Science', 'text' => 'Simple experiments that explain how things work.'],
                        ['title' => 'Study skills', 'text' => 'Note taking, revision and exam technique.'],
                    ],
                ]),
                $k->b('hours', [
                    'skin' => 'band', 'heading' => 'Class schedule', 'subheading' => 'Term time. Choose the slots that suit your family.',
                    'rows' => [
                        ['day' => 'Mathematics', 'time' => 'Mon and Wed, 4:00pm to 5:30pm'],
                        ['day' => 'English', 'time' => 'Tue and Thu, 4:00pm to 5:30pm'],
                        ['day' => 'Science', 'time' => 'Fri, 4:00pm to 6:00pm'],
                        ['day' => 'Study skills', 'time' => 'Sat, 10:00am to 12:00pm'],
                    ],
                    'note' => 'Times can change at the start of each term.',
                ]),
                $k->b('pricing', [
                    'anchor' => 'fees', 'heading' => 'Class fees', 'subheading' => 'Per month. All materials are included.',
                    'plans' => [
                        ['name' => 'One subject', 'price' => '$120', 'features' => ['4 lessons a month', 'Monthly progress report'], 'button_text' => 'Enroll', 'button_url' => '/contact'],
                        ['name' => 'Two subjects', 'price' => '$220', 'features' => ['8 lessons a month', 'Monthly progress report'], 'button_text' => 'Enroll', 'button_url' => '/contact'],
                        ['name' => 'Four subjects', 'price' => '$400', 'featured' => true, 'badge' => 'Best value', 'features' => ['16 lessons a month', 'Monthly progress report', 'Exam practice'], 'button_text' => 'Enroll', 'button_url' => '/contact'],
                    ],
                ]),
                $k->b('steps', [
                    'heading' => 'How to enroll',
                    'items' => [
                        ['title' => 'Choose subjects', 'text' => 'Pick the subjects and the schedule slots you need.'],
                        ['title' => 'Pay the monthly fee', 'text' => 'Pay online and we confirm your places.'],
                        ['title' => 'Start next lesson', 'text' => 'Come to your first class with a notebook. We provide the rest.'],
                    ],
                ]),
                $k->b('faq', [
                    'heading' => 'Questions parents ask',
                    'items' => [
                        ['q' => 'How do you decide my child’s level?', 'a' => 'Your child does a short written task in the first class and the teacher places them in the right group.'],
                        ['q' => 'What if we miss a class?', 'a' => 'Tell us in advance and we send the notes and homework so your child stays on track.'],
                        ['q' => 'Do you offer online classes?', 'a' => 'Ask us when you enroll. We can arrange online places for some subjects.'],
                        ['q' => 'Can I pay in two parts?', 'a' => 'Yes. Speak to the office and we will agree two payment dates.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Enroll before the term starts', 'text' => 'Send us a message and we will help you choose the right classes.', 'button_text' => 'Enroll now', 'button_url' => '/contact', 'button2_text' => 'Call the office', 'button2_url' => 'tel:+15550100100']),
            ],
            [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'About the school', 'heading' => 'Teachers who explain, not just mark',
                    'text' => "Brightfield Academy is a small school for children who need more time and a clearer explanation.\n\nOur teachers keep groups small, check understanding in every lesson and tell parents plainly how each child is doing.",
                    'points' => ['Groups of ten students', 'A written progress report every month', 'Homework that is marked and returned'],
                    'image' => $k->pic('academy-teacher', 4, 5), 'image_alt' => 'A tutor at a desk with books and a laptop',
                ]),
                $k->b('features', [
                    'skin' => 'subjects', 'center' => false, 'heading' => 'Our approach',
                    'cards' => [
                        ['title' => 'Explain first', 'text' => 'We make sure the idea is clear before we practise it.'],
                        ['title' => 'Practise often', 'text' => 'Short exercises in every lesson build confidence.'],
                        ['title' => 'Report honestly', 'text' => 'Parents get a clear picture, every month.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Come and meet the teachers', 'text' => 'Book a visit and see a class in action.', 'button_text' => 'Contact us', 'button_url' => '/contact']),
            ],
            [$k->contact('Talk to the office', 'Questions about places, fees or the schedule? Write to us and we reply within one business day.', '45 Sample Avenue, Charlotte, NC 28202', 'Mon to Fri, 8am to 6pm; Sat, 9am to 1pm')]
        ),
    ];

    // --------------------------------------------------------------- Consultant
    $k = new Kit('consultant', 'Okoye Advisory');
    $links = $k->links(['Services' => '/#services', 'Rates' => '/#rates']);

    $out['consultant'] = [
        'name' => 'Consultant', 'category' => 'Bookings', 'sort' => 22,
        'description' => 'Independent adviser: ruled service list, process, rates and live session booking.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#334155', 'color_heading' => '#1e293b',
            'color_accent' => '#1e293b', 'color_accent_text' => '#ffffff', 'color_accent2' => '#8a6a2f',
            'color_band' => '#f3f4f6', 'color_card' => '#ffffff', 'color_cta' => '#1e293b', 'color_line' => 'rgba(30, 41, 59, .16)',
            'color_footer' => '#1e293b', 'color_footer_text' => '#cbd5e1',
            'font_heading' => "'Lora', Georgia, serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '2px', 'width' => '1100px',
        ],
        'pages' => $k->pages(
            $k->nav($links, 'Book a session', '/#book'),
            $k->footer('Independent business advice for founders and managers, online or in person in Chicago.', $links, '200 Sample Plaza, Suite 12, Chicago, IL 60601', 'Mon to Fri, 9am to 5pm'),
            [
                $k->b('hero', [
                    'variant' => 'consultant', 'eyebrow' => 'Business advisory',
                    'heading' => 'Advice you can act on this week',
                    'sub' => 'One-hour sessions for founders and managers. We look at your numbers, your plan and your next step, and you leave with written notes.',
                    'button_text' => 'Book a session', 'button_url' => '/#book', 'button2_text' => 'How a session works', 'button2_url' => '#process',
                    'note' => 'Online, or in person in Chicago.',
                    'image' => $k->pic('consultant-hero', 4, 5), 'image_alt' => 'A business adviser in a navy blazer seated at a table with a notebook',
                ]),
                $k->b('features', [
                    'anchor' => 'services', 'center' => false, 'eyebrow' => 'Services', 'heading' => 'Where I can help',
                    'cards' => [
                        ['title' => 'Pricing and margins', 'text' => 'Work out what each product really costs you and set prices that leave a profit.'],
                        ['title' => 'Cash flow and planning', 'text' => 'Build a simple forecast so you know what you can spend, hire and save next quarter.'],
                        ['title' => 'Hiring and team structure', 'text' => 'Decide who to hire first, what to pay and how to set clear roles.'],
                    ],
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'anchor' => 'process', 'center' => false, 'heading' => 'How a session works',
                    'items' => [
                        ['title' => 'Book a time', 'text' => 'Choose a service, a day and a time that suits you.'],
                        ['title' => 'Share your numbers', 'text' => 'Send a short note and any figures you have before we meet.'],
                        ['title' => 'Meet for one hour', 'text' => 'We work through your questions, one at a time.'],
                        ['title' => 'Get written notes', 'text' => 'You receive a summary with clear next steps.'],
                    ],
                ]),
                $k->b('about', [
                    'eyebrow' => 'About', 'heading' => 'Practical, not theoretical',
                    'text' => 'Adaeze advises owner-managed businesses on pricing, cash and hiring. She asks direct questions, works from your own figures and puts the answer in writing.',
                    'points' => ['Works from your real numbers', 'Plain language, no jargon', 'Written notes after every session'],
                    'button_text' => 'More about me', 'button_url' => '/about',
                    'image' => $k->pic('consultant-about', 4, 5), 'image_alt' => 'Two colleagues reviewing a printed plan together at a table',
                ]),
                $k->b('pricing', [
                    'anchor' => 'rates', 'center' => false, 'heading' => 'Sessions and rates',
                    'plans' => [
                        ['name' => 'Single session', 'price' => '$150', 'period' => 'per hour', 'features' => ['60 minutes', 'Written notes after'], 'button_text' => 'Book now', 'button_url' => '#book'],
                        ['name' => 'Monthly plan', 'price' => '$500', 'period' => 'per month', 'featured' => true, 'badge' => 'Most chosen', 'features' => ['Four weekly sessions', 'WhatsApp support between sessions', 'Written notes after each session'], 'button_text' => 'Book now', 'button_url' => '#book'],
                    ],
                ]),
                $k->b('booking', ['anchor' => 'book', 'intro' => 'Pick a service, a day and a time.', 'note' => 'You will get a confirmation by email.']),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Questions people ask',
                    'items' => [
                        ['q' => 'Do you work with early-stage businesses?', 'a' => 'Yes. Many clients come with a business that is under two years old and a list of open decisions.'],
                        ['q' => 'Can sessions be online?', 'a' => 'Yes. We use a video call and share a document so you can follow along.'],
                        ['q' => 'What should I bring?', 'a' => 'Your last three months of sales and costs, if you have them, and your top three questions.'],
                        ['q' => 'Can I change my booking?', 'a' => 'Yes. Message us at least a day ahead and we will move it.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Start with one conversation', 'text' => 'Book an hour and leave with a clear next step.', 'button_text' => 'Book a session', 'button_url' => '#book', 'button2_text' => 'Send a message', 'button2_url' => '/contact']),
            ],
            [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'About', 'heading' => 'Advice from someone who has run the numbers',
                    'text' => "Okoye Advisory works with owners of small and growing businesses who want a second opinion they can trust.\n\nEvery engagement starts with your figures, ends with a written plan and avoids the jargon.",
                    'image' => $k->pic('consultant-about', 4, 5), 'image_alt' => 'Two colleagues reviewing a printed plan together at a table',
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'How I work',
                    'cards' => [
                        ['title' => 'Start with the facts', 'text' => 'We begin with your own numbers, not a template.'],
                        ['title' => 'Say it plainly', 'text' => 'You get a direct answer and the reasons for it.'],
                        ['title' => 'Write it down', 'text' => 'Every session ends with notes you can act on.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Let’s talk about your business', 'text' => 'Book a session or send a question first.', 'button_text' => 'Book a session', 'button_url' => '/#book']),
            ],
            [$k->contact('Get in touch', 'Not sure which session you need? Send a short note and we will point you to the right one.', '200 Sample Plaza, Suite 12, Chicago, IL 60601', 'Mon to Fri, 9am to 5pm')]
        ),
    ];

    // ------------------------------------------------------------ Digital Shelf
    $k = new Kit('digitalshelf', 'Digital Shelf');
    $links = $k->links(['Shelf' => '/#shelf']);

    $out['digital-shelf'] = [
        'name' => 'Digital Shelf', 'category' => 'Store', 'sort' => 32,
        'description' => 'E-books and downloads: covers on a shelf, bundles, author profile and protected delivery.',
        'theme' => [
            'color_bg' => '#f2f4ef', 'color_text' => '#3a4a40', 'color_heading' => '#10241c',
            'color_accent' => '#047857', 'color_accent_text' => '#ffffff', 'color_accent2' => '#f59e0b',
            'color_band' => '#e6ebe2', 'color_card' => '#ffffff', 'color_cta' => '#047857', 'color_line' => 'rgba(16, 36, 28, .14)',
            'color_footer' => '#0b3d2e', 'color_footer_text' => '#bfd6cb',
            'font_heading' => "'Plus Jakarta Sans', system-ui, sans-serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '14px', 'width' => '1180px',
        ],
        'pages' => $k->pages(
            $k->nav($links, 'Browse guides', '/#shelf'),
            $k->footer('Practical e-books and templates for small business owners, delivered as protected downloads.', $links, 'Online store, United States', 'Support: Mon to Fri, 9am to 5pm'),
            [
                $k->b('hero', [
                    'layout' => 'center', 'eyebrow' => 'E-books and templates',
                    'heading' => 'Guides that pay for themselves',
                    'sub' => 'Practical e-books for small business owners. Buy once, download instantly and read on any device.',
                    'button_text' => 'Browse the shelf', 'button_url' => '#shelf', 'button2_text' => 'How it works', 'button2_url' => '#how',
                ]),
                $k->b('products', [
                    'skin' => 'shelf', 'anchor' => 'shelf', 'heading' => 'Pick a guide', 'subheading' => 'Each one is short, practical and written to be used the same day.', 'button_text' => 'Get it',
                    'items' => [
                        ['name' => 'The Pricing Playbook', 'tag' => 'E-book', 'text' => 'Set prices that cover your costs and leave a profit.', 'price' => '$19', 'url' => '#', 'image' => $k->pic('digitalshelf-cover-1', 3, 4), 'image_alt' => 'Book cover in deep green with geometric shapes'],
                        ['name' => 'Small Business Ads', 'tag' => 'E-book', 'text' => 'Run your first ads without wasting your budget.', 'price' => '$15', 'url' => '#', 'image' => $k->pic('digitalshelf-cover-2', 3, 4), 'image_alt' => 'Book cover in warm amber with overlapping circles'],
                        ['name' => 'Bookkeeping in 30 Days', 'tag' => 'E-book', 'text' => 'A daily routine for clean records and calm tax seasons.', 'price' => '$24', 'url' => '#', 'image' => $k->pic('digitalshelf-cover-3', 3, 4), 'image_alt' => 'Book cover in pale stone with a grid pattern'],
                        ['name' => 'Invoice and Contract Pack', 'tag' => 'Templates', 'text' => 'Editable invoices, quotes and simple contracts.', 'price' => '$17', 'url' => '#', 'image' => $k->pic('digitalshelf-cover-4', 3, 4), 'image_alt' => 'Document pack cover in forest green with stacked rectangles'],
                    ],
                ]),
                $k->b('features', [
                    'heading' => 'Why buy here',
                    'cards' => [
                        ['title' => 'Instant download', 'text' => 'Your download link arrives by email as soon as your payment is confirmed.'],
                        ['title' => 'Read anywhere', 'text' => 'PDFs and spreadsheets open on any phone, tablet or computer.'],
                        ['title' => 'Protected files', 'text' => 'Every file is delivered through a private link made for you.'],
                    ],
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'anchor' => 'how', 'heading' => 'How it works',
                    'items' => [
                        ['title' => 'Pick a guide', 'text' => 'Read the short description and choose what you need.'],
                        ['title' => 'Pay securely', 'text' => 'Pay online. It takes about a minute.'],
                        ['title' => 'Download', 'text' => 'Open the link in your email and save the file.'],
                    ],
                ]),
                $k->b('pricing', [
                    'heading' => 'Bundles', 'subheading' => 'Buy together and pay less.',
                    'plans' => [
                        ['name' => 'Starter bundle', 'price' => '$29', 'features' => ['The Pricing Playbook', 'Small Business Ads'], 'button_text' => 'Get the bundle', 'button_url' => '#'],
                        ['name' => 'The full shelf', 'price' => '$59', 'featured' => true, 'badge' => 'Best value', 'features' => ['All four products', 'Download links stay in your email'], 'button_text' => 'Get the bundle', 'button_url' => '#'],
                    ],
                ]),
                $k->b('about', [
                    'eyebrow' => 'The author', 'heading' => 'Written by a working practitioner',
                    'text' => 'Every guide starts as notes from real client work. We cut it down to what you can use this week and leave out the theory.',
                    'button_text' => 'About the author', 'button_url' => '/about',
                    'image' => $k->pic('digitalshelf-author', 1, 1), 'image_alt' => 'The author seated at a desk with a laptop',
                ]),
                $k->b('faq', [
                    'heading' => 'Questions people ask',
                    'items' => [
                        ['q' => 'What format are the files?', 'a' => 'E-books are PDFs and templates are editable spreadsheets and documents.'],
                        ['q' => 'Can I read on my phone?', 'a' => 'Yes. Every file opens on phones, tablets and computers.'],
                        ['q' => 'What if my link does not work?', 'a' => 'Write to us with your order email and we will resend it.'],
                        ['q' => 'Will you add new guides?', 'a' => 'Yes. Join the newsletter on the contact page to hear first.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Start with one guide', 'text' => 'Read it today and put one idea to work tomorrow.', 'button_text' => 'Browse the shelf', 'button_url' => '#shelf', 'button2_text' => 'Ask a question', 'button2_url' => '/contact']),
            ],
            [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'About', 'heading' => 'Short guides for busy owners',
                    'text' => "Digital Shelf publishes e-books and templates for people who run small businesses and do not have time to read a textbook.\n\nEach title is edited down to the steps that work, with examples in dollars and everyday small-business settings.",
                    'image' => $k->pic('digitalshelf-author', 1, 1), 'image_alt' => 'The author seated at a desk with a laptop',
                ]),
                $k->b('features', [
                    'heading' => 'How we make guides',
                    'cards' => [
                        ['title' => 'Start from real work', 'text' => 'Every guide begins with problems clients actually bring.'],
                        ['title' => 'Cut it down', 'text' => 'We remove everything you will not use this week.'],
                        ['title' => 'Keep it updated', 'text' => 'We revise guides when prices, tools or rules change.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Find your next guide', 'text' => 'Browse the shelf and download in minutes.', 'button_text' => 'Browse the shelf', 'button_url' => '/#shelf']),
            ],
            [$k->contact('Contact support', 'Lost a download link or have a question about a guide? Write to us and we reply within one business day.', 'Online store, United States', 'Support: Mon to Fri, 9am to 5pm')]
        ),
    ];

    return $out;
};
