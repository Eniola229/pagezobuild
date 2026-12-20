/* Block library for the Pagezo page editor.
 *
 * The big sections (hero, store, booking ...) are rendered by the server from the same
 * code that renders the live site, so they arrive here as ready HTML (cfg.sections) and
 * always look exactly like the published page. This file adds the thumbnails, the
 * categories, and a few small building blocks (columns, card, heading, text, button ...)
 * built only from classes the published site already styles.
 */
(function () {
    'use strict';

    var svg = function (d) { return '<svg viewBox="0 0 44 30">' + d + '</svg>'; };

    var T = {
        nav: svg('<rect x="3" y="5" width="38" height="8" rx="2"/><path d="M8 9h6M26 9h3M31 9h3M36 9h2"/><path d="M3 20h38M3 25h24" stroke-dasharray="2 3"/>'),
        hero: svg('<rect x="3" y="3" width="38" height="24" rx="3"/><path d="M14 11h16M17 15.5h10"/><rect x="16" y="19.5" width="12" height="3.5" rx="1.75"/>'),
        features: svg('<rect x="3" y="4" width="11" height="9" rx="2"/><rect x="16.5" y="4" width="11" height="9" rx="2"/><rect x="30" y="4" width="11" height="9" rx="2"/><rect x="3" y="17" width="11" height="9" rx="2"/><rect x="16.5" y="17" width="11" height="9" rx="2"/><rect x="30" y="17" width="11" height="9" rx="2"/>'),
        products: svg('<rect x="3" y="3" width="8" height="24" rx="2"/><rect x="13" y="3" width="8" height="24" rx="2"/><rect x="23" y="3" width="8" height="24" rx="2"/><rect x="33" y="3" width="8" height="24" rx="2"/>'),
        steps: svg('<circle cx="8" cy="10" r="4"/><circle cx="22" cy="10" r="4"/><circle cx="36" cy="10" r="4"/><path d="M4 20h8M18 20h8M32 20h8M5 25h6M19 25h6M33 25h6"/>'),
        split: svg('<path d="M4 9h15M4 14h12M4 19h14"/><rect x="24" y="4" width="16" height="22" rx="3"/>'),
        faq: svg('<rect x="4" y="4" width="36" height="6" rx="2"/><rect x="4" y="12" width="36" height="6" rx="2"/><rect x="4" y="20" width="36" height="6" rx="2"/>'),
        cta: svg('<rect x="3" y="5" width="38" height="20" rx="4"/><path d="M13 12h18"/><rect x="16" y="16" width="12" height="4" rx="2"/>'),
        contact: svg('<rect x="3" y="6" width="17" height="8" rx="2"/><rect x="24" y="6" width="17" height="8" rx="2"/><rect x="3" y="17" width="17" height="8" rx="2"/><rect x="24" y="17" width="17" height="8" rx="2"/>'),
        quote: svg('<rect x="3" y="4" width="17" height="22" rx="3"/><rect x="24" y="4" width="17" height="22" rx="3"/><path d="M7 11h9M7 15h7M28 11h9M28 15h7"/>'),
        pricing: svg('<rect x="3" y="6" width="17" height="20" rx="3"/><rect x="24" y="3" width="17" height="24" rx="3"/><path d="M8 12h7M29 10h7M8 17h7M29 16h7"/>'),
        gallery: svg('<rect x="3" y="4" width="17" height="11" rx="2"/><rect x="24" y="4" width="17" height="11" rx="2"/><rect x="3" y="17" width="11" height="9" rx="2"/><rect x="16.5" y="17" width="11" height="9" rx="2"/><rect x="30" y="17" width="11" height="9" rx="2"/>'),
        list: svg('<path d="M5 8h22M5 15h18M5 22h20M33 8h6M33 15h6M33 22h6"/>'),
        clock: svg('<circle cx="22" cy="15" r="10"/><path d="M22 9v6l4 3"/>'),
        calendar: svg('<rect x="5" y="6" width="34" height="20" rx="3"/><path d="M5 12h34M13 3v5M31 3v5M12 18h4M20 18h4M28 18h4"/>'),
        donate: svg('<path d="M22 25s-9-5.6-9-12a5 5 0 0 1 9-3 5 5 0 0 1 9 3c0 6.4-9 12-9 12z"/>'),
        link: svg('<path d="M18 12h-3a5 5 0 0 0 0 10h3M26 12h3a5 5 0 0 1 0 10h-3M16 17h12"/>'),
        footer: svg('<rect x="3" y="4" width="38" height="22" rx="3"/><path d="M3 18h38M9 22h8M27 22h8"/>'),
        cols2: svg('<rect x="3" y="5" width="17" height="20" rx="2"/><rect x="24" y="5" width="17" height="20" rx="2"/>'),
        cols3: svg('<rect x="3" y="5" width="11" height="20" rx="2"/><rect x="16.5" y="5" width="11" height="20" rx="2"/><rect x="30" y="5" width="11" height="20" rx="2"/>'),
        card: svg('<rect x="8" y="4" width="28" height="22" rx="4"/><path d="M14 11h16M14 16h10"/>'),
        space: svg('<path d="M22 4v22M17 8l5-4 5 4M17 22l5 4 5-4"/>'),
        hr: svg('<path d="M4 15h36"/>'),
        heading: svg('<path d="M8 8v14M20 8v14M8 15h12M27 22V12l6-2v12"/>'),
        text: svg('<path d="M5 8h34M5 13h34M5 18h34M5 23h20"/>'),
        button: svg('<rect x="7" y="8" width="30" height="14" rx="7"/><path d="M16 15h12"/>'),
        ghost: svg('<rect x="7" y="8" width="30" height="14" rx="7" stroke-dasharray="3 2"/><path d="M16 15h12"/>'),
        image: svg('<rect x="4" y="4" width="36" height="22" rx="3"/><circle cx="14" cy="12" r="2.5"/><path d="M4 22l10-7 8 6 6-5 12 8"/>'),
        badge: svg('<rect x="9" y="9" width="26" height="12" rx="6"/><path d="M17 15h10"/>')
    };

    // which thumbnail and which group each server section type gets
    var TYPE_THUMB = {
        nav: 'nav', hero: 'hero', features: 'features', about: 'split', store: 'products', products: 'products',
        booking: 'calendar', donate: 'donate', pricing: 'pricing', steps: 'steps', menu: 'list', hours: 'clock',
        testimonials: 'quote', gallery: 'gallery', faq: 'faq', text: 'text', image: 'image', cta: 'cta',
        contact: 'contact', linktiles: 'link', footer: 'footer'
    };
    var GROUP = {
        nav: 'Top and bottom', footer: 'Top and bottom',
        store: 'Store, booking and giving', products: 'Store, booking and giving', booking: 'Store, booking and giving', donate: 'Store, booking and giving'
    };

    var PLACEHOLDER_IMG = 'data:image/svg+xml,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="800" height="600" viewBox="0 0 800 600"><rect width="800" height="600" fill="#e2e8f0"/><text x="400" y="310" text-anchor="middle" font-family="Arial, sans-serif" font-size="28" fill="#64748b">Double-click to choose a picture</text></svg>');

    // small building blocks: only classes the published site already styles, so they look right and stay responsive
    var BASIC = [
        ['cols2', '2 columns', 'Layout', T.cols2, '<div class="pb" data-block-type="columns"><div class="pb-cards"><div class="pb-card"><h3>First</h3><p>Write something here.</p></div><div class="pb-card"><h3>Second</h3><p>Write something here.</p></div></div></div>'],
        ['cols3', '3 columns', 'Layout', T.cols3, '<div class="pb" data-block-type="columns"><div class="pb-cards pb-cards-3"><div class="pb-card"><h3>One</h3><p>Text</p></div><div class="pb-card"><h3>Two</h3><p>Text</p></div><div class="pb-card"><h3>Three</h3><p>Text</p></div></div></div>'],
        ['card', 'Card', 'Layout', T.card, '<div class="pb-card"><h3>Card title</h3><p>Card text goes here.</p></div>'],
        ['tinted', 'Tinted band', 'Layout', T.cta, '<div class="pb" data-block-type="band"><div class="pb-tinted"><h2>A short headline</h2><p>Use a tinted band to make one message stand out.</p></div></div>'],
        ['spacer', 'Spacer', 'Layout', T.space, '<div style="height:48px"></div>'],
        ['divider', 'Divider', 'Layout', T.hr, '<hr style="border:0;border-top:1px solid rgba(127,127,127,.3);margin:24px auto;max-width:var(--pb-width,1100px)">'],

        ['heading', 'Heading', 'Basics', T.heading, '<h2>Your heading</h2>'],
        ['text', 'Text', 'Basics', T.text, '<p>Your text goes here. Double-click to edit it.</p>'],
        ['button', 'Button', 'Basics', T.button, '<a class="pb-btn" href="#">Button text</a>'],
        ['button-ghost', 'Outline button', 'Basics', T.ghost, '<a class="pb-btn pb-btn-ghost" href="#">Button text</a>'],
        ['image', 'Image', 'Basics', T.image, { type: 'image', src: PLACEHOLDER_IMG, attributes: { class: 'pb-img', alt: '' }, activeOnRender: 1 }],
        ['label', 'Label', 'Basics', T.badge, '<span class="pb-eyebrow">Label</span>']
    ];

    window.PBBlocks = function (editor, cfg) {
        var sections = cfg.sections || [];
        var order = ['Sections', 'Top and bottom', 'Store, booking and giving', 'Layout', 'Basics'];

        sections.forEach(function (s) {
            var group = GROUP[s.type] || 'Sections';
            editor.Blocks.add('sec-' + s.type, {
                label: s.label,
                media: T[TYPE_THUMB[s.type] || 'hero'],
                category: { id: group, label: group, open: group === 'Sections' },
                content: s.html,
                select: true,
                attributes: { 'data-pb-type': s.type }
            });
        });

        BASIC.forEach(function (b) {
            editor.Blocks.add('b-' + b[0], {
                label: b[1],
                media: b[3],
                category: { id: b[2], label: b[2], open: false },
                content: b[4],
                select: true
            });
        });

        return order;
    };
})();
