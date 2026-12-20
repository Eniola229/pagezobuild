<?php

use Database\Seeders\Templates\Kit;

/**
 * Featured templates (sort numbers 1 to 6, so they show first):
 *   Courses:  Cohort, Lingua
 *   Bookings: Clinic, PawHaus
 *   Store:    Cartwell (marketplace), Everline (fashion and lifestyle)
 * Each has 5 or 6 pages. All names, people, prices and copy are sample content
 * for the owner to replace. No reviews and no statistics are invented.
 * Prices are US dollars; phone and addresses are US samples.
 */
return function (): array {
    $out = [];
    $L = fn (string $label, string $url) => ['label' => $label, 'url' => $url];

    // ------------------------------------------------------------------ Cohort
    $k = new Kit('cohort', 'Northstar Bootcamp');
    $links = [$L('Home', '/'), $L('Curriculum', '/curriculum'), $L('Pricing', '/pricing'), $L('Instructors', '/instructors'), $L('Contact', '/contact')];
    $addr = '400 Sample Boulevard, Denver, CO 80202';
    $hrs = 'Mon to Fri, 9am to 6pm';
    $nav = $k->nav($links, 'Apply now', '/pricing');
    $footer = $k->footer('A part-time, live-online data analytics bootcamp taught by working analysts.', $links, $addr, $hrs);

    $out['cohort'] = [
        'name' => 'Cohort', 'category' => 'Courses', 'sort' => 1,
        'description' => 'Live cohort bootcamp: split orange hero, start dates, curriculum, instructors and payment plans. 5 pages.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#4b5563', 'color_heading' => '#111827',
            'color_accent' => '#d9480f', 'color_accent_text' => '#ffffff', 'color_accent2' => '#111827',
            'color_band' => '#f3f4f6', 'color_card' => '#ffffff', 'color_cta' => '#d9480f', 'color_line' => 'rgba(17, 24, 39, .16)',
            'color_footer' => '#111827', 'color_footer_text' => '#c4c8d0',
            'font_heading' => "'Space Grotesk', system-ui, sans-serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '0px', 'width' => '1180px',
        ],
        'pages' => $k->site($nav, $footer, [
            'home' => ['Home', [
                $k->b('hero', [
                    'variant' => 'cohort', 'eyebrow' => 'Next cohort starts in early March',
                    'heading' => 'Become a job-ready data analyst in 12 weeks',
                    'sub' => 'Live evening classes, real projects and career coaching, taught by analysts who do this work every day.',
                    'button_text' => 'Apply for the next cohort', 'button_url' => '/pricing', 'button2_text' => 'See the curriculum', 'button2_url' => '/curriculum',
                    'points' => ['12 weeks, part-time evenings', 'Live classes, not recordings', 'A portfolio of real projects'],
                    'image' => $k->pic('cohort-hero', 4, 5), 'image_alt' => 'A Black woman analyst presenting charts on a large screen to a small group',
                ]),
                $k->b('hours', [
                    'center' => true, 'heading' => 'Pick your start date', 'subheading' => 'Three cohorts a year, each with a small group.',
                    'rows' => [
                        ['day' => 'Spring cohort', 'time' => 'Starts early March, evenings'],
                        ['day' => 'Summer cohort', 'time' => 'Starts early June, evenings'],
                        ['day' => 'Fall cohort', 'time' => 'Starts early September, evenings'],
                    ],
                ]),
                $k->b('features', [
                    'skin' => 'band', 'center' => false, 'eyebrow' => 'What you will learn', 'heading' => 'The skills hiring managers ask for',
                    'cards' => [
                        ['title' => 'Spreadsheets and SQL', 'text' => 'Clean, join and summarize real data with the tools every analyst uses.'],
                        ['title' => 'Data visualization', 'text' => 'Turn numbers into charts that people understand at a glance.'],
                        ['title' => 'Python basics', 'text' => 'Automate repetitive work and explore larger data sets.'],
                        ['title' => 'Presenting insights', 'text' => 'Explain what the data means and what to do about it.'],
                    ],
                ]),
                $k->b('steps', [
                    'center' => false, 'heading' => 'How the bootcamp works',
                    'items' => [
                        ['title' => 'Apply', 'text' => 'Send a short application and book a call with our admissions team.'],
                        ['title' => 'Learn live', 'text' => 'Join two live classes a week and a weekly office hour.'],
                        ['title' => 'Build projects', 'text' => 'Finish three projects that become your portfolio.'],
                        ['title' => 'Get career support', 'text' => 'Work on your resume, portfolio and interviews with a coach.'],
                    ],
                ]),
                $k->b('features', [
                    'skin' => 'people', 'center' => false, 'heading' => 'Meet your instructors',
                    'cards' => [
                        ['title' => 'Maya Johnson', 'text' => 'Lead instructor, senior data analyst.', 'image' => $k->pic('cohort-instructor-1', 1, 1), 'image_alt' => 'Portrait of a Black woman instructor smiling'],
                        ['title' => 'Daniel Park', 'text' => 'SQL and databases, analytics engineer.', 'image' => $k->pic('cohort-instructor-2', 1, 1), 'image_alt' => 'Portrait of an Asian man instructor in a casual shirt'],
                        ['title' => 'Chris Miller', 'text' => 'Visualization and storytelling, BI developer.', 'image' => $k->pic('cohort-instructor-3', 1, 1), 'image_alt' => 'Portrait of a white man instructor with glasses'],
                    ],
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Questions before you apply',
                    'items' => [
                        ['q' => 'Do I need experience?', 'a' => 'No. We start from the basics. Comfort with spreadsheets and about ten hours a week for homework is enough.'],
                        ['q' => 'When are classes?', 'a' => 'Two evenings a week, online, plus an optional weekly office hour. Sessions are recorded if you miss one.'],
                        ['q' => 'What do I need?', 'a' => 'A laptop, a reliable internet connection and a free account on the tools we share before day one.'],
                        ['q' => 'Do you help with jobs?', 'a' => 'You get coaching on your resume, portfolio and interviews. We cannot promise a job, but we will help you prepare for one.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Ready to start?', 'text' => 'Applications for the next cohort are open.', 'button_text' => 'Apply now', 'button_url' => '/pricing', 'button2_text' => 'Talk to admissions', 'button2_url' => '/contact']),
            ]],
            'curriculum' => ['Curriculum', [
                $k->b('text', ['center' => false, 'eyebrow' => 'The curriculum', 'heading' => 'Twelve weeks, built around real projects', 'text' => 'Every two weeks you learn one skill and use it on a project. By the end you will have a portfolio of three projects you can show to employers.']),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Week by week',
                    'items' => [
                        ['q' => 'Weeks 1 and 2: Spreadsheets and data basics', 'a' => 'Formulas, pivot tables, cleaning messy data and asking good questions of a data set.'],
                        ['q' => 'Weeks 3 and 4: SQL', 'a' => 'Selecting, filtering, joining and summarizing data stored in databases.'],
                        ['q' => 'Weeks 5 and 6: Data visualization', 'a' => 'Choosing the right chart, building dashboards and avoiding misleading graphs.'],
                        ['q' => 'Weeks 7 and 8: Python for analysis', 'a' => 'Notebooks, data frames and simple automation for repetitive tasks.'],
                        ['q' => 'Weeks 9 and 10: Capstone project', 'a' => 'Choose a data set, ask your own question and present your findings.'],
                        ['q' => 'Weeks 11 and 12: Career preparation', 'a' => 'Portfolio review, resume work, mock interviews and a demo day.'],
                    ],
                ]),
                $k->b('features', [
                    'skin' => 'band', 'center' => false, 'heading' => 'Tools you will use',
                    'cards' => [
                        ['title' => 'Spreadsheets', 'text' => 'The everyday tool behind most business decisions.'],
                        ['title' => 'SQL databases', 'text' => 'How companies store and query their data.'],
                        ['title' => 'Python notebooks', 'text' => 'For analysis you can repeat and share.'],
                        ['title' => 'Dashboard tools', 'text' => 'Share live charts with your whole team.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'See it in action', 'text' => 'Book a call and we will walk you through a sample class.', 'button_text' => 'Talk to admissions', 'button_url' => '/contact']),
            ]],
            'pricing' => ['Pricing', [
                $k->b('pricing', [
                    'center' => false, 'eyebrow' => 'Pricing', 'heading' => 'One bootcamp, three ways to pay', 'subheading' => 'Tuition covers every class, project review and career session.',
                    'plans' => [
                        ['name' => 'Pay in full', 'price' => '$2,400', 'features' => ['12-week live bootcamp', 'Career coaching', 'Lifetime access to recordings'], 'button_text' => 'Apply', 'button_url' => '/contact'],
                        ['name' => 'Monthly plan', 'price' => '$450', 'period' => 'per month, 6 months', 'featured' => true, 'badge' => 'Most popular', 'features' => ['Everything in Pay in full', 'Spread the cost over six months', 'No interest'], 'button_text' => 'Apply', 'button_url' => '/contact'],
                        ['name' => 'Team seats', 'price' => 'Custom', 'features' => ['For companies training staff', 'Private cohort option', 'Invoice billing'], 'button_text' => 'Contact us', 'button_url' => '/contact'],
                    ],
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'center' => false, 'heading' => 'How to enroll',
                    'items' => [
                        ['title' => 'Apply', 'text' => 'Fill in the short application.'],
                        ['title' => 'Talk to us', 'text' => 'A 20-minute call to check the bootcamp is right for you.'],
                        ['title' => 'Reserve your seat', 'text' => 'Pay a deposit and receive your welcome pack.'],
                    ],
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Payment questions',
                    'items' => [
                        ['q' => 'Can I get a refund?', 'a' => 'Yes. You can cancel before the first class for a full refund of your deposit.'],
                        ['q' => 'Do you offer scholarships?', 'a' => 'We reserve a few seats each cohort for applicants who need support. Mention it in your application.'],
                        ['q' => 'Can my employer pay?', 'a' => 'Yes. We can invoice your company directly.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Reserve your seat', 'text' => 'Seats in each cohort are limited so every student gets attention.', 'button_text' => 'Apply now', 'button_url' => '/contact']),
            ]],
            'instructors' => ['Instructors', [
                $k->b('features', [
                    'skin' => 'people', 'center' => false, 'eyebrow' => 'Instructors', 'heading' => 'Taught by people who work with data every day',
                    'cards' => [
                        ['title' => 'Maya Johnson', 'text' => 'Maya leads the bootcamp. She is a senior analyst who has built reporting for retail and health teams.', 'image' => $k->pic('cohort-instructor-1', 1, 1), 'image_alt' => 'Portrait of a Black woman instructor smiling'],
                        ['title' => 'Daniel Park', 'text' => 'Daniel teaches SQL and databases. He works as an analytics engineer and loves clean data models.', 'image' => $k->pic('cohort-instructor-2', 1, 1), 'image_alt' => 'Portrait of an Asian man instructor in a casual shirt'],
                        ['title' => 'Chris Miller', 'text' => 'Chris teaches visualization. He builds dashboards for business teams and coaches presentations.', 'image' => $k->pic('cohort-instructor-3', 1, 1), 'image_alt' => 'Portrait of a white man instructor with glasses'],
                    ],
                ]),
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'How we teach', 'heading' => 'Live, practical and small',
                    'text' => 'Every class is live and every group is small. You work on real data from your first week, get feedback on every project and learn how analysts talk to the people who use their work.',
                    'points' => ['Live classes with time for questions', 'Feedback on every project', 'A coach for your career search'],
                    'image' => $k->pic('cohort-about', 4, 5), 'image_alt' => 'Students working together on laptops in a bright room',
                ]),
                $k->b('cta', ['heading' => 'Learn from the people who do the work', 'text' => 'Apply for the next cohort.', 'button_text' => 'Apply now', 'button_url' => '/pricing']),
            ]],
            'contact' => ['Contact', [
                $k->contact('Talk to admissions', 'Questions about the bootcamp, payment or the application? We reply within one business day.', $addr, $hrs),
            ]],
        ]),
    ];

    // ------------------------------------------------------------------ Lingua
    $k = new Kit('lingua', 'Lingua Lab');
    $links = [$L('Home', '/'), $L('Courses', '/courses'), $L('Teachers', '/teachers'), $L('Pricing', '/pricing'), $L('Contact', '/contact')];
    $addr = '88 Sample Street, Seattle, WA 98101';
    $hrs = 'Mon to Fri, 8am to 8pm; Sat, 9am to 2pm';
    $nav = $k->nav($links, 'Book a free trial', '/contact');
    $footer = $k->footer('Small live language classes online and in person, for adults and teens.', $links, $addr, $hrs);

    $out['lingua'] = [
        'name' => 'Lingua', 'category' => 'Courses', 'sort' => 2,
        'description' => 'Language school: friendly organic hero, language chips, level path, schedule and lesson packs. 5 pages.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#35525c', 'color_heading' => '#083344',
            'color_accent' => '#0e7490', 'color_accent_text' => '#ffffff', 'color_accent2' => '#f4727c',
            'color_band' => '#e3f5f8', 'color_card' => '#ffffff', 'color_cta' => '#0e7490', 'color_line' => 'rgba(8, 51, 68, .16)',
            'color_footer' => '#083344', 'color_footer_text' => '#b5d4dc',
            'font_heading' => "'DM Sans', system-ui, sans-serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '24px', 'width' => '1140px',
        ],
        'pages' => $k->site($nav, $footer, [
            'home' => ['Home', [
                $k->b('hero', [
                    'variant' => 'lingua', 'eyebrow' => 'Live language classes',
                    'heading' => 'Start speaking from your very first lesson',
                    'sub' => 'Small groups, friendly teachers and a clear path from first words to real conversations.',
                    'button_text' => 'Book a free trial', 'button_url' => '/contact', 'button2_text' => 'See courses', 'button2_url' => '/courses',
                    'note' => 'Classes online and in person.',
                    'image' => $k->pic('lingua-hero', 1, 1), 'image_alt' => 'A smiling Asian woman teacher holding a notebook in a bright classroom',
                ]),
                $k->b('features', [
                    'skin' => 'chips', 'center' => false, 'heading' => 'Choose your language',
                    'cards' => [
                        ['title' => 'Spanish', 'text' => 'Beginner to advanced'],
                        ['title' => 'French', 'text' => 'Beginner to advanced'],
                        ['title' => 'English', 'text' => 'For non-native speakers'],
                        ['title' => 'Mandarin', 'text' => 'Beginner to intermediate'],
                        ['title' => 'Japanese', 'text' => 'Beginner to intermediate'],
                        ['title' => 'German', 'text' => 'Beginner to advanced'],
                    ],
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'center' => false, 'heading' => 'Your path from first words to fluent conversation',
                    'items' => [
                        ['title' => 'Beginner', 'text' => 'Greetings, numbers and everyday phrases.'],
                        ['title' => 'Elementary', 'text' => 'Talk about your day, your family and your plans.'],
                        ['title' => 'Intermediate', 'text' => 'Share opinions and handle real conversations.'],
                        ['title' => 'Advanced', 'text' => 'Speak naturally about work, news and ideas.'],
                    ],
                ]),
                $k->b('about', [
                    'eyebrow' => 'Small live classes', 'heading' => 'You speak more because the class is small',
                    'text' => 'Every class has no more than eight students, so you speak in every lesson. Teachers correct gently, explain clearly and give you short practice between classes.',
                    'points' => ['No more than eight students per class', 'Native-speaking teachers', 'Short practice between lessons'],
                    'button_text' => 'Meet the teachers', 'button_url' => '/teachers',
                    'image' => $k->pic('lingua-class', 4, 5), 'image_alt' => 'A small group of adult students chatting around a table with their teacher',
                ]),
                $k->b('hours', [
                    'skin' => 'band', 'heading' => 'Weekly class schedule', 'subheading' => 'Choose the evening or weekend that fits your week.',
                    'rows' => [
                        ['day' => 'Monday and Wednesday', 'time' => '6:00pm to 7:30pm'],
                        ['day' => 'Tuesday and Thursday', 'time' => '7:00pm to 8:30pm'],
                        ['day' => 'Saturday', 'time' => '10:00am to 12:00pm'],
                    ],
                    'note' => 'Daytime and private lessons are available on request.',
                ]),
                $k->b('pricing', [
                    'heading' => 'Lesson packs', 'subheading' => 'Buy a pack and use it for any class.',
                    'plans' => [
                        ['name' => 'Starter', 'price' => '$140', 'period' => '8 lessons', 'features' => ['Group classes', 'Course materials'], 'button_text' => 'Choose', 'button_url' => '/contact'],
                        ['name' => 'Regular', 'price' => '$260', 'period' => '16 lessons', 'featured' => true, 'badge' => 'Most chosen', 'features' => ['Group classes', 'Course materials', 'One progress check'], 'button_text' => 'Choose', 'button_url' => '/contact'],
                        ['name' => 'Private', 'price' => '$55', 'period' => 'per lesson', 'features' => ['One to one', 'Your pace and goals'], 'button_text' => 'Choose', 'button_url' => '/contact'],
                    ],
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Questions students ask',
                    'items' => [
                        ['q' => 'How do I know my level?', 'a' => 'Take a free ten-minute placement chat with a teacher and we place you in the right class.'],
                        ['q' => 'Can I try a class first?', 'a' => 'Yes. Your first trial class is free, with no obligation to continue.'],
                        ['q' => 'Are classes online?', 'a' => 'Both. Most classes run online and some run in person at our studio.'],
                        ['q' => 'What if I miss a lesson?', 'a' => 'Tell us the day before and you can join another class that week.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Try a class for free', 'text' => 'Meet a teacher, try a lesson and see if it feels right.', 'button_text' => 'Book a free trial', 'button_url' => '/contact', 'button2_text' => 'See prices', 'button2_url' => '/pricing']),
            ]],
            'courses' => ['Courses', [
                $k->b('text', ['center' => false, 'eyebrow' => 'Courses', 'heading' => 'Courses for every level', 'text' => 'Each course runs for eight weeks with two classes a week. Pick your language and start at the level that suits you.']),
                $k->b('menu', [
                    'center' => false, 'heading' => 'Course list', 'subheading' => 'Price per eight-week course.',
                    'groups' => [
                        ['title' => 'Spanish', 'items' => [['name' => 'Beginner', 'text' => 'Everyday phrases and basic grammar.', 'price' => '$260'], ['name' => 'Intermediate', 'text' => 'Conversation and past and future tenses.', 'price' => '$260'], ['name' => 'Advanced', 'text' => 'Fluency, debate and writing.', 'price' => '$280']]],
                        ['title' => 'French', 'items' => [['name' => 'Beginner', 'text' => 'Greetings, travel and food.', 'price' => '$260'], ['name' => 'Intermediate', 'text' => 'Storytelling and everyday situations.', 'price' => '$260'], ['name' => 'Advanced', 'text' => 'Natural, confident French.', 'price' => '$280']]],
                        ['title' => 'English', 'items' => [['name' => 'Everyday English', 'text' => 'Confidence for daily life.', 'price' => '$240'], ['name' => 'Business English', 'text' => 'Meetings, emails and presentations.', 'price' => '$280'], ['name' => 'Exam preparation', 'text' => 'Practice and strategy for language exams.', 'price' => '$300']]],
                        ['title' => 'Mandarin and Japanese', 'items' => [['name' => 'Mandarin, beginner', 'text' => 'Tones, pinyin and daily phrases.', 'price' => '$280'], ['name' => 'Japanese, beginner', 'text' => 'Hiragana, katakana and basic conversation.', 'price' => '$280']]],
                    ],
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'center' => false, 'heading' => 'How to join',
                    'items' => [
                        ['title' => 'Book a free trial', 'text' => 'Try a class and meet a teacher.'],
                        ['title' => 'Get your level', 'text' => 'We recommend the right course.'],
                        ['title' => 'Start learning', 'text' => 'Join your class and begin speaking.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Not sure which course?', 'text' => 'Talk to us and we will suggest one.', 'button_text' => 'Contact us', 'button_url' => '/contact']),
            ]],
            'teachers' => ['Teachers', [
                $k->b('features', [
                    'skin' => 'people', 'center' => true, 'heading' => 'Meet your teachers', 'subheading' => 'Native speakers who love helping people talk.',
                    'cards' => [
                        ['title' => 'Mei Tanaka', 'text' => 'Japanese and Mandarin', 'image' => $k->pic('lingua-teacher-1', 1, 1), 'image_alt' => 'Portrait of an Asian woman teacher smiling'],
                        ['title' => 'Carlos Rivera', 'text' => 'Spanish', 'image' => $k->pic('lingua-teacher-2', 1, 1), 'image_alt' => 'Portrait of a Latino man teacher with a warm smile'],
                        ['title' => 'Amara Okafor', 'text' => 'English and French', 'image' => $k->pic('lingua-teacher-3', 1, 1), 'image_alt' => 'Portrait of a Black woman teacher in a bright room'],
                    ],
                ]),
                $k->b('about', [
                    'eyebrow' => 'Our approach', 'heading' => 'Speaking first, grammar when you need it',
                    'text' => 'We believe you learn a language by using it. Every lesson starts with talking, then adds the grammar that makes it clearer. Mistakes are welcome here.',
                    'points' => ['Speaking in every class', 'Gentle, useful corrections', 'Practice you can do in ten minutes'],
                    'image' => $k->pic('lingua-class', 4, 5), 'image_alt' => 'A small group of adult students chatting around a table with their teacher',
                ]),
                $k->b('cta', ['heading' => 'Meet a teacher', 'text' => 'Book a free trial class.', 'button_text' => 'Book a free trial', 'button_url' => '/contact']),
            ]],
            'pricing' => ['Pricing', [
                $k->b('pricing', [
                    'heading' => 'Simple lesson packs', 'subheading' => 'No joining fee. Packs are valid for six months.',
                    'plans' => [
                        ['name' => 'Starter', 'price' => '$140', 'period' => '8 lessons', 'features' => ['Group classes', 'Course materials'], 'button_text' => 'Choose', 'button_url' => '/contact'],
                        ['name' => 'Regular', 'price' => '$260', 'period' => '16 lessons', 'featured' => true, 'badge' => 'Most chosen', 'features' => ['Group classes', 'Course materials', 'One progress check'], 'button_text' => 'Choose', 'button_url' => '/contact'],
                        ['name' => 'Private', 'price' => '$55', 'period' => 'per lesson', 'features' => ['One to one', 'Your pace and goals'], 'button_text' => 'Choose', 'button_url' => '/contact'],
                    ],
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Pricing questions',
                    'items' => [
                        ['q' => 'Can I share a pack?', 'a' => 'Packs are for one student, but you can book a friend into a class at the group rate.'],
                        ['q' => 'Do you offer discounts?', 'a' => 'Students and returning learners get a discount. Ask us when you book.'],
                        ['q' => 'What are the payment options?', 'a' => 'Pay by card online, or ask us about paying in two parts.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Start with a free trial', 'text' => 'No payment needed to try a class.', 'button_text' => 'Book a free trial', 'button_url' => '/contact']),
            ]],
            'contact' => ['Contact', [
                $k->contact('Say hello', 'Questions about levels, schedules or prices? Write to us and we reply within one business day.', $addr, $hrs),
            ]],
        ]),
    ];

    // ------------------------------------------------------------------ Clinic
    $k = new Kit('clinic', 'Meridian Health');
    $links = [$L('Home', '/'), $L('Services', '/services'), $L('Our team', '/team'), $L('Book online', '/book'), $L('Contact', '/contact')];
    $addr = '1200 Sample Parkway, Suite 200, Denver, CO 80206';
    $hrs = 'Mon to Fri, 8am to 6pm; Sat, 9am to 1pm';
    $nav = $k->nav($links, 'Book appointment', '/book');
    $footer = $k->footer('Family medicine and preventive care for adults and children, with same-week appointments.', $links, $addr, $hrs);

    $out['clinic'] = [
        'name' => 'Clinic', 'category' => 'Bookings', 'sort' => 3,
        'description' => 'Medical practice: calm blue hero, key facts strip, services, doctors, clinic hours and online booking. 5 pages.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#3f5566', 'color_heading' => '#0f2d44',
            'color_accent' => '#1d6fa5', 'color_accent_text' => '#ffffff', 'color_accent2' => '#5bb98c',
            'color_band' => '#eaf4fa', 'color_card' => '#ffffff', 'color_cta' => '#1d6fa5', 'color_line' => 'rgba(15, 45, 68, .14)',
            'color_footer' => '#0f2d44', 'color_footer_text' => '#b8cbd9',
            'font_heading' => "'Plus Jakarta Sans', system-ui, sans-serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '14px', 'width' => '1160px',
        ],
        'pages' => $k->site($nav, $footer, [
            'home' => ['Home', [
                $k->b('hero', [
                    'variant' => 'clinic', 'eyebrow' => 'Family medicine and preventive care',
                    'heading' => 'Care that listens, close to home',
                    'sub' => 'See a doctor who knows you. Book online in a minute, with appointments often available the same week.',
                    'button_text' => 'Book appointment', 'button_url' => '/book', 'button2_text' => 'Call the clinic', 'button2_url' => 'tel:+15550100100',
                    'points' => ['Online booking, day or night', 'Adults and children welcome', 'Clear prices before your visit'],
                    'image' => $k->pic('clinic-hero', 4, 5), 'image_alt' => 'A friendly white woman doctor in a white coat greeting a patient in a bright consultation room',
                ]),
                $k->b('features', [
                    'skin' => 'strip', 'center' => false,
                    'cards' => [
                        ['title' => 'Same-week appointments', 'text' => 'Book online and see a doctor this week.'],
                        ['title' => 'Evening hours', 'text' => 'Open late on Tuesday and Thursday.'],
                        ['title' => 'Video visits', 'text' => 'Follow-ups by video, from home.'],
                    ],
                ]),
                $k->b('features', [
                    'skin' => 'services', 'center' => false, 'eyebrow' => 'Our services', 'heading' => 'Everyday care for the whole family',
                    'cards' => [
                        ['title' => 'Primary care', 'text' => 'Check-ups, illness visits and managing long-term conditions.'],
                        ['title' => 'Preventive care', 'text' => 'Screenings, vaccines and advice to stay well.'],
                        ['title' => 'Women’s health', 'text' => 'Routine exams, contraception advice and support.'],
                        ['title' => 'Children’s health', 'text' => 'Growth checks, school forms and vaccines.'],
                        ['title' => 'Lab tests', 'text' => 'Common blood tests and results explained clearly.'],
                        ['title' => 'Mental wellbeing', 'text' => 'A safe place to talk and a plan to feel better.'],
                    ],
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'center' => false, 'heading' => 'Book in three steps',
                    'items' => [
                        ['title' => 'Choose a visit', 'text' => 'Pick the type of appointment you need.'],
                        ['title' => 'Pick a time', 'text' => 'See open times for your doctor and choose one.'],
                        ['title' => 'Get a confirmation', 'text' => 'We send a reminder before your visit.'],
                    ],
                ]),
                $k->b('about', [
                    'eyebrow' => 'About the clinic', 'heading' => 'Time to talk, and time to listen',
                    'text' => 'Meridian Health is an independent clinic. We keep visits unhurried, explain things in plain language and make sure you leave knowing what happens next.',
                    'points' => ['Unhurried visits', 'Plain-language explanations', 'Prices shown before you book'],
                    'button_text' => 'Meet our team', 'button_url' => '/team',
                    'image' => $k->pic('clinic-about', 5, 4), 'image_alt' => 'The bright, calm waiting area of a modern clinic',
                ]),
                $k->b('features', [
                    'skin' => 'people', 'center' => false, 'heading' => 'Meet our doctors',
                    'cards' => [
                        ['title' => 'Dr. Sarah Bennett', 'text' => 'Family medicine', 'image' => $k->pic('clinic-doctor-1', 1, 1), 'image_alt' => 'Portrait of a white woman doctor in a white coat'],
                        ['title' => 'Dr. James Okafor', 'text' => 'Internal medicine', 'image' => $k->pic('clinic-doctor-2', 1, 1), 'image_alt' => 'Portrait of a Black man doctor with a stethoscope'],
                        ['title' => 'Dr. Lin Chen', 'text' => 'Pediatrics', 'image' => $k->pic('clinic-doctor-3', 1, 1), 'image_alt' => 'Portrait of an Asian woman doctor smiling'],
                    ],
                ]),
                $k->b('hours', [
                    'center' => true, 'heading' => 'Clinic hours',
                    'rows' => [
                        ['day' => 'Monday, Wednesday, Friday', 'time' => '8:00am to 5:00pm'],
                        ['day' => 'Tuesday and Thursday', 'time' => '8:00am to 7:00pm'],
                        ['day' => 'Saturday', 'time' => '9:00am to 1:00pm'],
                        ['day' => 'Sunday', 'time' => 'Closed'],
                    ],
                    'note' => 'For emergencies, call 911 or go to your nearest emergency room.',
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Before your visit',
                    'items' => [
                        ['q' => 'What should I bring to my first visit?', 'a' => 'Photo ID, your insurance card if you have one, a list of medicines you take and any recent test results.'],
                        ['q' => 'Do you accept insurance?', 'a' => 'We work with many major plans and also offer clear self-pay prices. Call us to check your plan.'],
                        ['q' => 'How do I cancel or change a visit?', 'a' => 'Use the link in your confirmation message, or call us at least 24 hours ahead.'],
                        ['q' => 'Do you see children?', 'a' => 'Yes. Our pediatrician sees children from newborn to age 17.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Book your appointment online', 'text' => 'It takes about a minute, and you will get a confirmation straight away.', 'button_text' => 'Book appointment', 'button_url' => '/book', 'button2_text' => 'Call us', 'button2_url' => 'tel:+15550100100']),
            ]],
            'services' => ['Services', [
                $k->b('text', ['center' => false, 'eyebrow' => 'Services and prices', 'heading' => 'Clear prices, no surprises', 'text' => 'These are our self-pay prices. If you have insurance, your cost may be lower. Call us and we will check before you come.']),
                $k->b('menu', [
                    'center' => false, 'heading' => 'Self-pay prices',
                    'groups' => [
                        ['title' => 'Primary care', 'items' => [['name' => 'New patient visit', 'text' => '45 minutes', 'price' => '$180'], ['name' => 'Follow-up visit', 'text' => '20 minutes', 'price' => '$110'], ['name' => 'Annual physical', 'text' => 'Full check-up', 'price' => '$220']]],
                        ['title' => 'Preventive care', 'items' => [['name' => 'Flu shot', 'price' => '$35'], ['name' => 'Vision screening', 'price' => '$45'], ['name' => 'School or sports form', 'price' => '$40']]],
                        ['title' => 'Diagnostics', 'items' => [['name' => 'Basic blood panel', 'price' => '$75'], ['name' => 'ECG', 'text' => 'Heart rhythm test', 'price' => '$90'], ['name' => 'Urine test', 'price' => '$25']]],
                    ],
                ]),
                $k->b('features', [
                    'skin' => 'services', 'center' => false, 'heading' => 'What to expect',
                    'cards' => [
                        ['title' => 'Check in', 'text' => 'Arrive ten minutes early. Forms can be filled online first.'],
                        ['title' => 'Your visit', 'text' => 'Your doctor listens, examines and explains each step.'],
                        ['title' => 'Afterwards', 'text' => 'You get a written summary and next steps by message.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Ready to book?', 'text' => 'Choose a time that works for you.', 'button_text' => 'Book appointment', 'button_url' => '/book']),
            ]],
            'team' => ['Our team', [
                $k->b('features', [
                    'skin' => 'people', 'center' => false, 'eyebrow' => 'Our team', 'heading' => 'Doctors you can talk to',
                    'cards' => [
                        ['title' => 'Dr. Sarah Bennett', 'text' => 'Family medicine. Sarah cares for adults and teenagers and enjoys long-term relationships with patients.', 'image' => $k->pic('clinic-doctor-1', 1, 1), 'image_alt' => 'Portrait of a white woman doctor in a white coat'],
                        ['title' => 'Dr. James Okafor', 'text' => 'Internal medicine. James focuses on heart health, diabetes and managing long-term conditions.', 'image' => $k->pic('clinic-doctor-2', 1, 1), 'image_alt' => 'Portrait of a Black man doctor with a stethoscope'],
                        ['title' => 'Dr. Lin Chen', 'text' => 'Pediatrics. Lin looks after children from newborn to age 17 and supports new parents.', 'image' => $k->pic('clinic-doctor-3', 1, 1), 'image_alt' => 'Portrait of an Asian woman doctor smiling'],
                    ],
                ]),
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'Our approach', 'heading' => 'Care built around you',
                    'text' => 'We keep our schedule realistic so you never feel rushed. Every patient gets a plan in writing and a way to reach us with questions.',
                    'image' => $k->pic('clinic-about', 5, 4), 'image_alt' => 'The bright, calm waiting area of a modern clinic',
                ]),
                $k->b('cta', ['heading' => 'Meet your doctor', 'text' => 'Book a first visit online.', 'button_text' => 'Book appointment', 'button_url' => '/book']),
            ]],
            'book' => ['Book online', [
                $k->b('text', ['center' => false, 'eyebrow' => 'Book online', 'heading' => 'Book an appointment', 'text' => 'Choose your visit, pick a day and time, and we will send a confirmation by email. For anything urgent, call us on +1 (555) 010-0100.']),
                $k->b('booking', ['intro' => 'Choose a visit type, then pick a day and a time.', 'note' => 'You will get a confirmation by email.']),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Booking questions',
                    'items' => [
                        ['q' => 'Can I book for a family member?', 'a' => 'Yes. Enter their name and date of birth when you book.'],
                        ['q' => 'What is your cancellation policy?', 'a' => 'Please cancel at least 24 hours ahead so someone else can use the slot.'],
                        ['q' => 'Is this for emergencies?', 'a' => 'No. For emergencies call 911 or go to the nearest emergency room.'],
                    ],
                ]),
            ]],
            'contact' => ['Contact', [
                $k->contact('Contact the clinic', 'Questions about your visit, billing or records? Write to us and we reply within one business day.', $addr, $hrs),
            ]],
        ]),
    ];

    // ----------------------------------------------------------------- PawHaus
    $k = new Kit('pawhaus', 'PawHaus Pet Care');
    $links = [$L('Home', '/'), $L('Services', '/services'), $L('Book', '/book'), $L('About', '/about'), $L('Contact', '/contact')];
    $addr = '350 Sample Lane, Nashville, TN 37203';
    $hrs = 'Mon to Fri, 7am to 7pm; Sat, 8am to 5pm; Sun, 9am to 2pm';
    $nav = $k->nav($links, 'Book a visit', '/book');
    $footer = $k->footer('Grooming, daycare and walks for dogs and cats, from a team that treats every pet like family.', $links, $addr, $hrs);

    $out['pawhaus'] = [
        'name' => 'PawHaus', 'category' => 'Bookings', 'sort' => 4,
        'description' => 'Pet grooming, daycare and walks: playful rounded look, tilted photo cards, price lists and live booking. 5 pages.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#5b4352', 'color_heading' => '#3a1030',
            'color_accent' => '#be185d', 'color_accent_text' => '#ffffff', 'color_accent2' => '#facc15',
            'color_band' => '#fff4b8', 'color_card' => '#ffffff', 'color_cta' => '#be185d', 'color_line' => 'rgba(58, 16, 48, .16)',
            'color_footer' => '#3a1030', 'color_footer_text' => '#e6cfe0',
            'font_heading' => "'Fraunces', Georgia, serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '20px', 'width' => '1140px',
        ],
        'pages' => $k->site($nav, $footer, [
            'home' => ['Home', [
                $k->b('hero', [
                    'variant' => 'pawhaus', 'eyebrow' => 'Pet grooming, daycare and walks',
                    'heading' => 'Happy, clean and well-loved pets',
                    'sub' => 'Gentle grooming, safe play and friendly walks, with online booking that takes one minute.',
                    'button_text' => 'Book a visit', 'button_url' => '/book', 'button2_text' => 'See prices', 'button2_url' => '/services',
                    'note' => 'Weekday walk-ins welcome.',
                    'image' => $k->pic('pawhaus-hero', 4, 5), 'image_alt' => 'A smiling white woman groomer holding a fluffy dog in a bright grooming studio',
                ]),
                $k->b('features', [
                    'center' => false, 'eyebrow' => 'What we do', 'heading' => 'Care for every kind of pet parent',
                    'cards' => [
                        ['title' => 'Grooming', 'text' => 'Baths, haircuts and nail trims in a calm, one-pet-at-a-time studio.'],
                        ['title' => 'Daycare', 'text' => 'Supervised play in small groups, with rest breaks and fresh water.'],
                        ['title' => 'Dog walking', 'text' => 'Thirty-minute walks with a friendly walker who sends you a photo.'],
                        ['title' => 'Cat care', 'text' => 'Gentle grooming and drop-in visits for cats that prefer home.'],
                    ],
                ]),
                $k->b('steps', [
                    'skin' => 'band', 'center' => false, 'heading' => 'Book in three steps',
                    'items' => [
                        ['title' => 'Pick a service', 'text' => 'Choose grooming, daycare or a walk, and your pet’s size.'],
                        ['title' => 'Choose a time', 'text' => 'See open times and pick the one that suits you.'],
                        ['title' => 'Drop off and relax', 'text' => 'We send you updates and a photo when your pet is ready.'],
                    ],
                ]),
                $k->b('gallery', [
                    'center' => false, 'heading' => 'Fresh from the salon',
                    'images' => [
                        ['url' => $k->pic('pawhaus-gallery-1', 1, 1), 'alt' => 'A fluffy golden dog freshly groomed with a blue bandana', 'caption' => 'Bruno, spa day'],
                        ['url' => $k->pic('pawhaus-gallery-2', 1, 1), 'alt' => 'A small white terrier smiling after a bath', 'caption' => 'Mochi, fresh trim'],
                        ['url' => $k->pic('pawhaus-gallery-3', 1, 1), 'alt' => 'A fluffy grey cat relaxing after grooming', 'caption' => 'Luna, brushed and happy'],
                    ],
                ]),
                $k->b('pricing', [
                    'heading' => 'Popular packages', 'subheading' => 'Prices for a medium-sized dog. Other sizes on the price list.',
                    'plans' => [
                        ['name' => 'Bath and brush', 'price' => '$65', 'features' => ['Gentle bath and dry', 'Brush out', 'Ear cleaning'], 'button_text' => 'Book', 'button_url' => '/book'],
                        ['name' => 'Full groom', 'price' => '$85', 'featured' => true, 'badge' => 'Most booked', 'features' => ['Bath and haircut', 'Nail trim', 'Bandana or bow'], 'button_text' => 'Book', 'button_url' => '/book'],
                        ['name' => 'Day of play', 'price' => '$45', 'features' => ['Full-day daycare', 'Rest and water breaks', 'Photo update'], 'button_text' => 'Book', 'button_url' => '/book'],
                    ],
                ]),
                $k->b('about', [
                    'eyebrow' => 'Meet the team', 'heading' => 'Animal lovers, trained and patient',
                    'text' => 'Our team is certified in pet first aid and trained to handle nervous pets gently. We take our time, and we never rush a groom.',
                    'points' => ['Certified in pet first aid', 'Small groups and one-pet-at-a-time grooming', 'Photo updates during your pet’s visit'],
                    'button_text' => 'About us', 'button_url' => '/about',
                    'image' => $k->pic('pawhaus-team', 5, 4), 'image_alt' => 'A diverse team of three pet groomers smiling with a dog in a bright studio',
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Questions pet parents ask',
                    'items' => [
                        ['q' => 'Do pets need vaccinations?', 'a' => 'Yes. Please bring proof of up-to-date rabies and core vaccines for daycare and boarding.'],
                        ['q' => 'How long does a groom take?', 'a' => 'Most grooms take two to three hours. We send you a message when your pet is ready.'],
                        ['q' => 'Do you groom nervous pets?', 'a' => 'Yes. Tell us when you book and we will give extra time and go slowly.'],
                        ['q' => 'Can I stay while my pet is groomed?', 'a' => 'You are welcome to wait in our lounge, and we love photo updates too.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Give your pet a treat', 'text' => 'Book a groom, a play day or a walk online.', 'button_text' => 'Book a visit', 'button_url' => '/book', 'button2_text' => 'Call us', 'button2_url' => 'tel:+15550100100']),
            ]],
            'services' => ['Services', [
                $k->b('text', ['center' => false, 'eyebrow' => 'Services and prices', 'heading' => 'Clear prices for every pet', 'text' => 'Grooming prices depend on your dog’s size and coat. If your pet needs extra time, we will tell you before we start.']),
                $k->b('menu', [
                    'center' => false, 'heading' => 'Price list',
                    'groups' => [
                        ['title' => 'Full groom, by size', 'items' => [['name' => 'Small, up to 20 lb', 'price' => '$65'], ['name' => 'Medium, 21 to 50 lb', 'price' => '$85'], ['name' => 'Large, 51 to 90 lb', 'price' => '$105'], ['name' => 'Extra large, over 90 lb', 'price' => '$125']]],
                        ['title' => 'Add-ons', 'items' => [['name' => 'Nail trim', 'price' => '$15'], ['name' => 'Teeth brushing', 'price' => '$12'], ['name' => 'Deshedding treatment', 'price' => '$25'], ['name' => 'Flea and tick bath', 'price' => '$20']]],
                        ['title' => 'Daycare and walks', 'items' => [['name' => 'Half-day daycare', 'price' => '$30'], ['name' => 'Full-day daycare', 'price' => '$45'], ['name' => '30-minute walk', 'price' => '$22'], ['name' => 'Cat drop-in visit', 'price' => '$20']]],
                    ],
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'What is included',
                    'cards' => [
                        ['title' => 'Gentle products', 'text' => 'Pet-safe shampoos, with options for sensitive skin.'],
                        ['title' => 'Safe spaces', 'text' => 'Clean rooms, fresh water and rest breaks all day.'],
                        ['title' => 'Updates', 'text' => 'A message and a photo when your pet is ready.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Ready to book?', 'text' => 'Pick a service and a time.', 'button_text' => 'Book a visit', 'button_url' => '/book']),
            ]],
            'book' => ['Book', [
                $k->b('text', ['center' => false, 'eyebrow' => 'Book online', 'heading' => 'Book a visit', 'text' => 'Choose a service, a day and a time. We will send you a confirmation and a reminder.']),
                $k->b('booking', ['intro' => 'Pick a service, a day and a time.', 'note' => 'You will get a confirmation by email.']),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Booking questions',
                    'items' => [
                        ['q' => 'Can I change my booking?', 'a' => 'Yes. Message us at least 24 hours before and we will move it.'],
                        ['q' => 'Do you need a deposit?', 'a' => 'Long grooming appointments may need a small deposit to hold the time.'],
                        ['q' => 'What if my pet is unwell?', 'a' => 'Please tell us and we will reschedule. We cannot groom pets with contagious illnesses.'],
                    ],
                ]),
            ]],
            'about' => ['About', [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'Our story', 'heading' => 'Started with one rescue dog and a lot of love',
                    'text' => "PawHaus began when our founder started grooming friends’ pets in her garage. Today we are a small studio and daycare with a team that treats every pet like family.\n\nWe keep things calm, take our time and send you updates, so you never have to wonder how your pet is doing.",
                    'image' => $k->pic('pawhaus-team', 5, 4), 'image_alt' => 'A diverse team of three pet groomers smiling with a dog in a bright studio',
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'Our promises',
                    'cards' => [
                        ['title' => 'Gentle handling', 'text' => 'We never rush, and we stop if your pet is stressed.'],
                        ['title' => 'Honest prices', 'text' => 'We tell you the cost before we start.'],
                        ['title' => 'Safe and clean', 'text' => 'Everything is cleaned between pets.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Come and say hello', 'text' => 'Book a visit or stop by during opening hours.', 'button_text' => 'Book a visit', 'button_url' => '/book']),
            ]],
            'contact' => ['Contact', [
                $k->contact('Say hello', 'Questions about services, prices or your pet’s needs? Write to us and we reply within one business day.', $addr, $hrs),
            ]],
        ]),
    ];

    // ---------------------------------------------------------------- Cartwell
    $k = new Kit('cartwell', 'Cartwell');
    $links = [$L('Shop', '/shop'), $L('Deals', '/deals'), $L('Shipping and returns', '/shipping'), $L('Contact', '/contact')];
    $flinks = [$L('Home', '/'), $L('Shop', '/shop'), $L('Deals', '/deals'), $L('Shipping and returns', '/shipping'), $L('About', '/about'), $L('Contact', '/contact')];
    $addr = '500 Sample Commerce Drive, Columbus, OH 43215';
    $hrs = 'Customer care: Mon to Fri, 8am to 8pm; Sat, 9am to 5pm';
    $nav = $k->b('nav', [
        'brand' => 'Cartwell', 'topbar' => 'Free shipping on orders over $50  |  30-day returns on most items',
        'search' => 'Search products, brands and categories', 'search_url' => '/shop',
        'links' => $links, 'cta_text' => 'Shop now', 'cta_url' => '/shop',
        'subnav' => [$L('All products', '/shop'), $L('Electronics', '/shop'), $L('Home and kitchen', '/shop'), $L('Fashion', '/shop'), $L('Beauty and care', '/shop'), $L('Fitness', '/shop'), $L('Today’s deals', '/deals')],
    ]);
    $footer = $k->footer('An online store for everyday electronics, home, fashion and fitness, with fast shipping and easy returns.', $flinks, $addr, $hrs);
    $products = [
        ['name' => 'Wireless noise-cancelling headphones', 'tag' => 'Sale', 'price' => '$79', 'old_price' => '$109', 'image' => $k->pic('cartwell-product-1', 1, 1), 'image_alt' => 'Over-ear wireless headphones in matte black'],
        ['name' => 'Smart fitness watch', 'tag' => 'Sale', 'price' => '$89', 'old_price' => '$119', 'image' => $k->pic('cartwell-product-2', 1, 1), 'image_alt' => 'A smart fitness watch with a black strap'],
        ['name' => 'Everyday backpack, 25 L', 'price' => '$54', 'image' => $k->pic('cartwell-product-3', 1, 1), 'image_alt' => 'A grey everyday backpack'],
        ['name' => 'LED desk lamp with USB port', 'tag' => 'Sale', 'price' => '$32', 'old_price' => '$42', 'image' => $k->pic('cartwell-product-4', 1, 1), 'image_alt' => 'A slim white LED desk lamp'],
        ['name' => 'Programmable coffee maker', 'tag' => 'New', 'price' => '$64', 'image' => $k->pic('cartwell-product-5', 1, 1), 'image_alt' => 'A black programmable coffee maker with a glass carafe'],
        ['name' => 'Lightweight running shoes', 'tag' => 'New', 'price' => '$72', 'image' => $k->pic('cartwell-product-6', 1, 1), 'image_alt' => 'A pair of lightweight running shoes'],
        ['name' => 'Insulated steel bottle, 32 oz', 'price' => '$28', 'image' => $k->pic('cartwell-product-7', 1, 1), 'image_alt' => 'A large insulated steel water bottle'],
        ['name' => 'Portable Bluetooth speaker', 'tag' => 'New', 'price' => '$45', 'image' => $k->pic('cartwell-product-8', 1, 1), 'image_alt' => 'A compact portable Bluetooth speaker'],
    ];
    foreach ($products as &$pr) {
        $pr['url'] = '/shop';
    }
    unset($pr);
    $deals = [
        array_merge($products[0], ['name' => 'Wireless noise-cancelling headphones']),
        array_merge($products[1]),
        array_merge($products[3]),
        array_merge($products[4], ['tag' => 'Sale', 'price' => '$49', 'old_price' => '$64']),
        array_merge($products[5], ['tag' => 'Sale', 'price' => '$56', 'old_price' => '$72']),
        array_merge($products[6], ['tag' => 'Sale', 'price' => '$21', 'old_price' => '$28']),
        array_merge($products[7], ['tag' => 'Sale', 'price' => '$34', 'old_price' => '$45']),
        array_merge($products[2], ['tag' => 'Sale', 'price' => '$42', 'old_price' => '$54']),
    ];

    $out['cartwell'] = [
        'name' => 'Cartwell', 'category' => 'Store', 'sort' => 5,
        'description' => 'Full online marketplace: announcement bar, search and category menu, banners, category tiles, sale prices and live shop. 6 pages.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#475569', 'color_heading' => '#131a2a',
            'color_accent' => '#c2410c', 'color_accent_text' => '#ffffff', 'color_accent2' => '#fb923c',
            'color_band' => '#f1f3f7', 'color_card' => '#ffffff', 'color_cta' => '#131a2a', 'color_line' => 'rgba(19, 26, 42, .14)',
            'color_footer' => '#0d1220', 'color_footer_text' => '#aab3c5',
            'font_heading' => "'Plus Jakarta Sans', system-ui, sans-serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '10px', 'width' => '1240px',
        ],
        'pages' => $k->site($nav, $footer, [
            'home' => ['Home', [
                $k->b('hero', [
                    'layout' => 'cover', 'eyebrow' => 'Winter sale is on',
                    'heading' => 'Everything you need, delivered fast',
                    'sub' => 'Shop electronics, home, fashion and fitness in one place. Free shipping over $50 and easy 30-day returns.',
                    'button_text' => 'Shop now', 'button_url' => '/shop', 'button2_text' => 'See today’s deals', 'button2_url' => '/deals',
                    'image' => $k->pic('cartwell-hero', 16, 9), 'image_alt' => 'A flat lay of headphones, a backpack, a coffee maker and running shoes on a bright surface',
                ]),
                $k->b('features', [
                    'skin' => 'trust', 'center' => false,
                    'cards' => [
                        ['title' => 'Free shipping', 'text' => 'On orders over $50'],
                        ['title' => '30-day returns', 'text' => 'Easy returns on most items'],
                        ['title' => 'Secure checkout', 'text' => 'Pay with major cards'],
                        ['title' => 'Help when you need it', 'text' => 'Support seven days a week'],
                    ],
                ]),
                $k->b('promos', [
                    'skin' => 'categories', 'center' => false, 'heading' => 'Shop by category',
                    'items' => [
                        ['title' => 'Electronics', 'url' => '/shop', 'image' => $k->pic('cartwell-cat-1', 1, 1), 'image_alt' => 'Headphones, a tablet and a phone on a table'],
                        ['title' => 'Home and kitchen', 'url' => '/shop', 'image' => $k->pic('cartwell-cat-2', 1, 1), 'image_alt' => 'A bright kitchen counter with a coffee maker and plants'],
                        ['title' => 'Fashion', 'url' => '/shop', 'image' => $k->pic('cartwell-cat-3', 1, 1), 'image_alt' => 'Folded clothes and a pair of sneakers'],
                        ['title' => 'Beauty and care', 'url' => '/shop', 'image' => $k->pic('cartwell-cat-4', 1, 1), 'image_alt' => 'Skincare bottles on a pale surface'],
                        ['title' => 'Fitness', 'url' => '/shop', 'image' => $k->pic('cartwell-cat-5', 1, 1), 'image_alt' => 'Dumbbells, a yoga mat and a water bottle'],
                        ['title' => 'Office and desk', 'url' => '/shop', 'image' => $k->pic('cartwell-cat-6', 1, 1), 'image_alt' => 'A tidy desk with a lamp, a notebook and a plant'],
                    ],
                ]),
                $k->b('products', ['center' => false, 'heading' => 'Best sellers', 'button_text' => 'View', 'items' => array_slice($products, 0, 4)]),
                $k->b('promos', [
                    'skin' => 'banners',
                    'items' => [
                        ['title' => 'Upgrade your home office', 'text' => 'Desk lamps, chairs and organizers', 'button_text' => 'Shop office', 'tag' => 'Sale', 'url' => '/shop', 'image' => $k->pic('cartwell-promo-1', 3, 2), 'image_alt' => 'A modern home office with a desk, lamp and chair'],
                        ['title' => 'Move more this winter', 'text' => 'Activewear and gym gear', 'button_text' => 'Shop fitness', 'url' => '/shop', 'image' => $k->pic('cartwell-promo-2', 3, 2), 'image_alt' => 'A person tying running shoes on a city street in winter'],
                    ],
                ]),
                $k->b('products', ['center' => false, 'heading' => 'New arrivals', 'button_text' => 'View', 'items' => array_slice($products, 4, 4)]),
                $k->b('newsletter', ['skin' => 'navy', 'heading' => 'Get deals in your inbox', 'text' => 'Join our list for early access to sales and new arrivals. Unsubscribe any time.']),
            ]],
            'shop' => ['Shop', [
                $k->b('text', ['center' => false, 'eyebrow' => 'Shop', 'heading' => 'All products', 'text' => 'Browse everything in the store. Your products, prices and stock appear here automatically.']),
                $k->b('store', ['limit' => 24, 'layout' => 'grid', 'buy_label' => 'Add to cart']),
                $k->b('cta', ['heading' => 'Can’t find what you need?', 'text' => 'Our team is happy to help you choose.', 'button_text' => 'Contact us', 'button_url' => '/contact']),
            ]],
            'deals' => ['Deals', [
                $k->b('text', ['center' => false, 'eyebrow' => 'Deals', 'heading' => 'Deals of the week', 'text' => 'Limited-time prices on popular items. When a deal ends, the old price returns.']),
                $k->b('products', ['center' => false, 'heading' => 'On sale now', 'button_text' => 'View', 'items' => $deals]),
                $k->b('newsletter', ['skin' => 'navy', 'heading' => 'Never miss a deal', 'text' => 'We email our best deals once a week.']),
            ]],
            'shipping' => ['Shipping and returns', [
                $k->b('features', [
                    'center' => false, 'eyebrow' => 'Help', 'heading' => 'Shipping, returns and payment',
                    'cards' => [
                        ['title' => 'Shipping', 'text' => 'Orders ship within two business days. Orders over $50 ship free; otherwise a flat rate applies.'],
                        ['title' => 'Returns', 'text' => 'Return most items within 30 days in their original condition for a refund to your original payment method.'],
                        ['title' => 'Payment', 'text' => 'We accept major credit and debit cards. Your payment details are processed securely.'],
                    ],
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Common questions',
                    'items' => [
                        ['q' => 'How long does delivery take?', 'a' => 'Standard delivery takes three to seven business days. Express options are shown at checkout.'],
                        ['q' => 'How do I track my order?', 'a' => 'You will receive an email with a tracking link when your order ships.'],
                        ['q' => 'How do I start a return?', 'a' => 'Contact us with your order number and we will send you a return label.'],
                        ['q' => 'Can I change or cancel an order?', 'a' => 'Write to us as soon as possible. We can change an order before it ships.'],
                        ['q' => 'Do you ship internationally?', 'a' => 'Shipping options and fees for your country are shown at checkout.'],
                        ['q' => 'What if an item arrives damaged?', 'a' => 'Send us a photo within seven days and we will replace it or refund you.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Still need help?', 'text' => 'Our customer care team is here seven days a week.', 'button_text' => 'Contact us', 'button_url' => '/contact']),
            ]],
            'about' => ['About', [
                $k->b('about', [
                    'eyebrow' => 'About Cartwell', 'heading' => 'A better way to shop for everyday things',
                    'text' => "Cartwell started as a small online store for everyday electronics and home goods. Today we carry thousands of products from brands we have tested ourselves.\n\nWe keep prices clear, ship quickly and make returns easy, so shopping online feels simple.",
                    'points' => ['Clear prices and honest deals', 'Fast shipping and easy returns', 'Real people in customer care'],
                    'image' => $k->pic('cartwell-about', 5, 4), 'image_alt' => 'Warehouse staff packing orders into boxes',
                ]),
                $k->b('features', [
                    'center' => false, 'heading' => 'What we stand for',
                    'cards' => [
                        ['title' => 'Fair prices', 'text' => 'We show the full price before checkout, with no surprises.'],
                        ['title' => 'Quality checked', 'text' => 'We test products and remove the ones that disappoint.'],
                        ['title' => 'Helpful people', 'text' => 'A real person answers every message.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Start shopping', 'text' => 'Browse the store and find something good.', 'button_text' => 'Shop now', 'button_url' => '/shop']),
            ]],
            'contact' => ['Contact', [
                $k->contact('Customer care', 'Questions about an order, a return or a product? Write to us and we reply within one business day.', $addr, $hrs),
            ]],
        ]),
    ];

    // ---------------------------------------------------------------- Everline
    $k = new Kit('everline', 'Everline');
    $links = [$L('Shop', '/shop'), $L('Collections', '/collections'), $L('Shipping', '/shipping'), $L('About', '/about')];
    $flinks = [$L('Home', '/'), $L('Shop', '/shop'), $L('Collections', '/collections'), $L('Shipping and returns', '/shipping'), $L('About', '/about'), $L('Contact', '/contact')];
    $addr = '90 Sample Row, New York, NY 10012';
    $hrs = 'Customer care: Mon to Fri, 9am to 6pm';
    $nav = $k->b('nav', [
        'brand' => 'Everline', 'topbar' => 'Free shipping and free returns on orders over $100',
        'links' => $links, 'cta_text' => 'Shop now', 'cta_url' => '/shop',
    ]);
    $footer = $k->footer('Considered clothing and home pieces, made from natural materials and designed to last.', $flinks, $addr, $hrs);
    $ev = [
        ['name' => 'Relaxed linen shirt', 'tag' => 'New', 'price' => '$78', 'image' => $k->pic('everline-product-1', 3, 4), 'image_alt' => 'A relaxed white linen shirt on a hanger'],
        ['name' => 'Wide-leg tailored trousers', 'tag' => 'New', 'price' => '$96', 'image' => $k->pic('everline-product-2', 3, 4), 'image_alt' => 'Wide-leg tailored trousers in sand, laid flat'],
        ['name' => 'Merino crew sweater', 'price' => '$118', 'image' => $k->pic('everline-product-3', 3, 4), 'image_alt' => 'A folded oatmeal merino crew sweater'],
        ['name' => 'Wrap midi dress', 'tag' => 'New', 'price' => '$138', 'image' => $k->pic('everline-product-4', 3, 4), 'image_alt' => 'A forest green wrap midi dress on a hanger'],
        ['name' => 'Oversized wool coat', 'price' => '$240', 'image' => $k->pic('everline-product-5', 3, 4), 'image_alt' => 'A camel oversized wool coat on a mannequin'],
        ['name' => 'Organic cotton tee', 'price' => '$38', 'image' => $k->pic('everline-product-6', 3, 4), 'image_alt' => 'A folded charcoal organic cotton t-shirt'],
        ['name' => 'Straight-leg chinos', 'price' => '$88', 'image' => $k->pic('everline-product-7', 3, 4), 'image_alt' => 'Straight-leg chinos in olive, laid flat'],
        ['name' => 'Canvas weekender bag', 'price' => '$120', 'image' => $k->pic('everline-product-8', 3, 4), 'image_alt' => 'A natural canvas weekender bag with leather handles'],
    ];
    foreach ($ev as &$pr) {
        $pr['url'] = '/shop';
    }
    unset($pr);
    $tiles = [
        ['title' => 'Women', 'text' => 'Shirts, dresses and knitwear', 'button_text' => 'Shop women', 'url' => '/shop', 'image' => $k->pic('everline-cat-1', 4, 5), 'image_alt' => 'A Black woman in a tailored linen outfit standing against a plain wall'],
        ['title' => 'Men', 'text' => 'Tees, chinos and outerwear', 'button_text' => 'Shop men', 'url' => '/shop', 'image' => $k->pic('everline-cat-2', 4, 5), 'image_alt' => 'An Asian man in a casual overshirt and chinos'],
        ['title' => 'Home', 'text' => 'Bags, throws and linens', 'button_text' => 'Shop home', 'url' => '/shop', 'image' => $k->pic('everline-cat-3', 4, 5), 'image_alt' => 'A neutral linen throw and ceramic vase in a calm room'],
    ];

    $out['everline'] = [
        'name' => 'Everline', 'category' => 'Store', 'sort' => 6,
        'description' => 'Premium fashion and lifestyle store: lookbook hero, collection tiles, quiet product grids and live shop. 6 pages.',
        'theme' => [
            'color_bg' => '#ffffff', 'color_text' => '#57534e', 'color_heading' => '#1c1917',
            'color_accent' => '#b91c1c', 'color_accent_text' => '#ffffff', 'color_accent2' => '#1c1917',
            'color_band' => '#f3f2ef', 'color_card' => '#ffffff', 'color_cta' => '#1c1917', 'color_line' => 'rgba(28, 25, 23, .16)',
            'color_footer' => '#1c1917', 'color_footer_text' => '#b8b3ad',
            'font_heading' => "'Cormorant Garamond', Georgia, serif", 'font_body' => "'Inter', system-ui, sans-serif",
            'radius' => '0px', 'width' => '1240px',
        ],
        'pages' => $k->site($nav, $footer, [
            'home' => ['Home', [
                $k->b('hero', [
                    'layout' => 'cover',
                    'heading' => 'The new season edit',
                    'sub' => 'Natural fabrics, easy shapes and pieces you will wear for years.',
                    'button_text' => 'Shop new arrivals', 'button_url' => '/shop', 'button2_text' => 'View collections', 'button2_url' => '/collections',
                    'image' => $k->pic('everline-hero', 16, 9), 'image_alt' => 'A diverse group of three models in neutral linen and wool outfits walking in a sunlit street',
                ]),
                $k->b('promos', ['skin' => 'tiles', 'center' => false, 'heading' => 'Shop by collection', 'items' => $tiles]),
                $k->b('products', ['center' => false, 'heading' => 'New this week', 'button_text' => 'View', 'items' => array_slice($ev, 0, 4)]),
                $k->b('features', [
                    'skin' => 'promises', 'center' => false,
                    'cards' => [
                        ['title' => 'Free shipping', 'text' => 'On orders over $100.'],
                        ['title' => 'Free returns', 'text' => 'Return within 30 days, no questions.'],
                        ['title' => 'Secure checkout', 'text' => 'Pay safely with major cards.'],
                    ],
                ]),
                $k->b('about', [
                    'eyebrow' => 'Our materials', 'heading' => 'Made to last',
                    'text' => 'We choose natural fibers like linen, wool and organic cotton, and work with small factories that pay fair wages. Fewer, better pieces that look good for years.',
                    'points' => ['Natural fibers', 'Small, well-run factories', 'Repairs and care advice'],
                    'button_text' => 'About Everline', 'button_url' => '/about',
                    'image' => $k->pic('everline-about', 4, 5), 'image_alt' => 'Hands folding a stack of natural linen fabric in a bright workshop',
                ]),
                $k->b('products', ['center' => false, 'heading' => 'Best sellers', 'button_text' => 'View', 'items' => array_slice($ev, 4, 4)]),
                $k->b('gallery', [
                    'center' => false, 'heading' => 'The lookbook',
                    'images' => [
                        ['url' => $k->pic('everline-lookbook-1', 2, 3), 'alt' => 'A white woman in a green wrap dress by a window', 'caption' => 'The wrap dress'],
                        ['url' => $k->pic('everline-lookbook-2', 2, 3), 'alt' => 'A Black man in a camel coat on a city street', 'caption' => 'The wool coat'],
                        ['url' => $k->pic('everline-lookbook-3', 2, 3), 'alt' => 'An Asian woman in a linen shirt and tailored trousers', 'caption' => 'Linen and tailoring'],
                    ],
                ]),
                $k->b('newsletter', ['skin' => 'ink', 'heading' => 'Join the list', 'text' => 'New arrivals, restocks and the occasional sale, once a week.']),
            ]],
            'shop' => ['Shop', [
                $k->b('text', ['center' => false, 'eyebrow' => 'Shop', 'heading' => 'All pieces', 'text' => 'Browse the full collection. Your products, prices and sizes appear here automatically.']),
                $k->b('store', ['limit' => 24, 'layout' => 'grid', 'buy_label' => 'Add to bag']),
                $k->b('cta', ['heading' => 'Need help with sizing?', 'text' => 'Write to us and we will help you choose.', 'button_text' => 'Contact us', 'button_url' => '/contact']),
            ]],
            'collections' => ['Collections', [
                $k->b('promos', ['skin' => 'tiles', 'center' => false, 'eyebrow' => 'Collections', 'heading' => 'Shop by collection', 'items' => $tiles]),
                $k->b('products', ['center' => false, 'heading' => 'Featured pieces', 'button_text' => 'View', 'items' => array_slice($ev, 2, 4)]),
                $k->b('cta', ['heading' => 'Looking for something specific?', 'text' => 'Browse the full shop.', 'button_text' => 'Shop all', 'button_url' => '/shop']),
            ]],
            'shipping' => ['Shipping and returns', [
                $k->b('features', [
                    'skin' => 'promises', 'center' => false, 'eyebrow' => 'Help', 'heading' => 'Shipping and returns',
                    'cards' => [
                        ['title' => 'Shipping', 'text' => 'Orders ship in two business days. Free over $100, otherwise a flat rate.'],
                        ['title' => 'Returns', 'text' => 'Free returns within 30 days in original condition.'],
                        ['title' => 'Care', 'text' => 'Every piece includes simple care instructions.'],
                    ],
                ]),
                $k->b('faq', [
                    'center' => false, 'heading' => 'Common questions',
                    'items' => [
                        ['q' => 'How long does delivery take?', 'a' => 'Standard delivery takes three to six business days. Express options appear at checkout.'],
                        ['q' => 'How do I find my size?', 'a' => 'Each product page has a size guide. If you are between sizes, we suggest sizing up.'],
                        ['q' => 'How do I return an item?', 'a' => 'Use the return form in your order email and we will send a prepaid label.'],
                        ['q' => 'Can I exchange an item?', 'a' => 'Yes. Start a return and choose exchange, and we will send the new size.'],
                        ['q' => 'Do you ship internationally?', 'a' => 'Yes. Shipping fees and duties are shown at checkout.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'Questions?', 'text' => 'We reply within one business day.', 'button_text' => 'Contact us', 'button_url' => '/contact']),
            ]],
            'about' => ['About', [
                $k->b('about', [
                    'skin' => 'reverse', 'eyebrow' => 'About Everline', 'heading' => 'Fewer, better things',
                    'text' => "Everline began with a simple idea: clothes should be comfortable, well made and made to last.\n\nWe design each piece in New York and make it with small partners who care about craft. We would rather you buy one thing you love than five you forget.",
                    'image' => $k->pic('everline-about', 4, 5), 'image_alt' => 'Hands folding a stack of natural linen fabric in a bright workshop',
                ]),
                $k->b('features', [
                    'skin' => 'promises', 'center' => false, 'heading' => 'How we work',
                    'cards' => [
                        ['title' => 'Natural fibers', 'text' => 'Linen, wool and organic cotton.'],
                        ['title' => 'Fair partners', 'text' => 'Small makers with fair wages.'],
                        ['title' => 'Built to last', 'text' => 'Repairs and care advice included.'],
                    ],
                ]),
                $k->b('cta', ['heading' => 'See the collection', 'text' => 'Browse our latest pieces.', 'button_text' => 'Shop now', 'button_url' => '/shop']),
            ]],
            'contact' => ['Contact', [
                $k->contact('Customer care', 'Questions about sizing, an order or a return? Write to us and we reply within one business day.', $addr, $hrs),
            ]],
        ]),
    ];

    return $out;
};
