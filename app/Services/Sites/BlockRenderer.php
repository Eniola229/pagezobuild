<?php

namespace App\Services\Sites;

/**
 * Turns section blocks JSON into clean HTML. One place renders sections, so
 * templates, the AI site builder, the editor's section library and site pages
 * all speak the same shape:
 *
 *   ['id' => 's1', 'type' => 'hero', 'props' => ['heading' => ..., 'sub' => ..., 'button_text' => ..., 'image' => ...]]
 *
 * Every block may also carry three layout props that only add classes/ids:
 *   tpl    -> class "tpl-<slug>" on the section wrapper (scopes a template's CSS)
 *   skin   -> class "sk-<name>" on the section wrapper (a look for that one section)
 *   anchor -> id on the section wrapper (so "#how" links work)
 *
 * Every value is escaped here. The only raw HTML anywhere on a seller site is
 * the designated custom-code slots (site/page settings), which the owner-level
 * sanitiser treats separately. Zero emojis and no inline SVG: icons are drawn
 * with CSS, so the editor's HTML cleaner can never break them.
 */
class BlockRenderer
{
    /** Section types shown in the editor's section library. */
    public static function catalog(): array
    {
        return [
            'nav' => 'Top menu',
            'hero' => 'Hero banner',
            'features' => 'Feature cards',
            'about' => 'About / text with image',
            'store' => 'Store (live products)',
            'products' => 'Product cards (manual)',
            'booking' => 'Booking (live services)',
            'donate' => 'Donate (live giving form)',
            'pricing' => 'Pricing table',
            'steps' => 'Steps / how it works',
            'menu' => 'Menu / price list',
            'hours' => 'Opening hours / timetable',
            'testimonials' => 'Testimonials',
            'gallery' => 'Image gallery',
            'faq' => 'Questions',
            'text' => 'Plain text',
            'image' => 'Single image',
            'cta' => 'Call to action',
            'contact' => 'Contact details',
            'linktiles' => 'Link tiles (Link-in-Bio)',
            'footer' => 'Footer',
        ];
    }

    public static function render(array $blocks): string
    {
        $r = new self();
        $out = [];

        foreach ($blocks as $i => $block) {
            $type = is_string($block['type'] ?? null) ? $block['type'] : '';
            if ($type === '' || ! method_exists($r, 'section'.str_replace('_', '', ucwords($type, '_')))) {
                continue;
            }
            $method = 'section'.str_replace('_', '', ucwords($type, '_'));
            $props = is_array($block['props'] ?? null) ? $block['props'] : [];
            $id = 's'.($i + 1);

            $classes = 'pb'.self::scopeClass($props, 'tpl', 'tpl-').self::scopeClass($props, 'skin', 'sk-');
            $anchor = self::slug($props['anchor'] ?? '');

            $out[] = '<div class="'.$classes.'"'.($anchor !== '' ? ' id="'.$anchor.'"' : '')
                .' data-block-id="'.$id.'" data-block-type="'.e($type).'">'.$r->{$method}($props).'</div>';
        }

        return implode("\n", $out);
    }

    /** Fresh ids for newly created blocks (the AI and the section library use this). */
    public static function withIds(array $blocks): array
    {
        return array_values(array_map(function ($n, $b) {
            $b['id'] = $b['id'] ?? 's'.($n + 1);

            return $b;
        }, array_keys($blocks), $blocks));
    }

    // ---- helpers ----------------------------------------------------------------

    private static function e(mixed $v): string
    {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8', false);
    }

    private static function str(array $props, string $key, string $default = ''): string
    {
        return e(trim((string) ($props[$key] ?? '')) !== '' ? $props[$key] : $default);
    }

    private static function slug(mixed $v): string
    {
        return preg_replace('/[^a-z0-9-]/', '', strtolower((string) $v));
    }

    private static function scopeClass(array $props, string $key, string $prefix): string
    {
        $s = self::slug($props[$key] ?? '');

        return $s !== '' ? ' '.$prefix.$s : '';
    }

    private static function href(array $props, string $key, string $default = '#'): string
    {
        $url = trim((string) ($props[$key] ?? ''));
        if ($url === '') {
            return $default;
        }
        // Only http(s), mailto, tel, same-site paths (not //host) and #anchors are allowed out.
        if (! preg_match('~^(https?://|mailto:|tel:|/(?!/)|#)~i', $url)) {
            return $default;
        }

        return e($url);
    }

    private static function img(array $props, string $key, string $alt = ''): string
    {
        $url = trim((string) ($props[$key] ?? ''));
        // http(s), embedded images, or a same-site path (not //host).
        if ($url === '' || ! preg_match('~^(https?://|data:image/|/(?!/))~i', $url)) {
            return '';
        }

        return '<img class="pb-img" src="'.e($url).'" alt="'.e($props[$key.'_alt'] ?? $alt).'" loading="lazy">';
    }

    private static function rows(array $props, string $key): array
    {
        return array_values(array_filter(is_array($props[$key] ?? null) ? $props[$key] : [], 'is_array'));
    }

    /** A list of plain strings (or ['text' => ...] rows) with empty ones dropped. */
    private static function lines(array $props, string $key): array
    {
        $raw = $props[$key] ?? [];
        if (is_string($raw)) {
            $raw = preg_split('/\s*[;\n]\s*/', trim($raw)) ?: [];
        }

        return array_values(array_filter(array_map(
            fn ($x) => trim((string) (is_array($x) ? ($x['text'] ?? '') : $x)),
            (array) $raw
        ), fn ($s) => $s !== ''));
    }

    private static function points(array $p, string $key = 'points'): string
    {
        $items = self::lines($p, $key);

        return $items ? '<ul class="pb-points">'.implode('', array_map(fn ($s) => '<li>'.self::e($s).'</li>', $items)).'</ul>' : '';
    }

    private static function eyebrow(array $p): string
    {
        $t = self::str($p, 'eyebrow');

        return $t !== '' ? '<span class="pb-eyebrow">'.$t.'</span>' : '';
    }

    private static function heading(array $p, string $tag = 'h2'): string
    {
        $t = self::str($p, 'heading');
        $sub = self::str($p, 'subheading');
        $eyebrow = self::eyebrow($p);

        return ($t === '' && $sub === '' && $eyebrow === '') ? '' : '<header class="pb-head'.(($p['center'] ?? true) ? ' center' : '').'">'
            .$eyebrow.($t !== '' ? "<$tag>$t</$tag>" : '').($sub !== '' ? '<p class="pb-sub">'.$sub.'</p>' : '').'</header>';
    }

    private static function button(array $p, string $tKey = 'button_text', string $uKey = 'button_url', string $class = 'pb-btn'): string
    {
        $text = self::str($p, $tKey);
        if ($text === '') {
            return '';
        }

        return '<a class="'.$class.'" href="'.self::href($p, $uKey).'">'.$text.'</a>';
    }

    // ---- sections ---------------------------------------------------------------

    protected function sectionNav(array $p): string
    {
        $links = implode('', array_map(fn ($l) => '<a href="'.self::href($l, 'url').'">'.self::e($l['label'] ?? '').'</a>', self::rows($p, 'links')));
        $cta = self::button($p, 'cta_text', 'cta_url', 'pb-btn pb-nav-cta');

        return '<nav class="pb-nav"><a class="pb-nav-brand" href="/">'.self::str($p, 'brand', 'My site').'</a>'
            .'<div class="pb-nav-links">'.$links.'</div>'.$cta.'</nav>';
    }

    protected function sectionHero(array $p): string
    {
        $img = self::img($p, 'image', (string) ($p['heading'] ?? ''));
        $v = self::slug($p['variant'] ?? '');
        $layout = in_array($p['layout'] ?? '', ['split', 'cover', 'center'], true) ? $p['layout'] : '';

        if ($v !== '') {
            $class = 'v-'.$v;
        } elseif ($layout !== '' && ($img !== '' || $layout === 'center')) {
            $class = $layout;
        } else {
            $class = $img !== '' ? 'split' : '';
        }

        $hasMedia = $img !== '' || $v !== '';
        $media = $img !== '' ? $img : ($v !== '' ? '<div class="pb-ph"></div>' : '');

        $actions = self::button($p).self::button($p, 'button2_text', 'button2_url', 'pb-btn pb-btn-ghost');
        $note = self::str($p, 'note');

        return '<section class="pb-hero '.$class.'">'
            .'<div class="pb-hero-text">'.self::eyebrow($p)
            .'<h1>'.self::str($p, 'heading', 'Welcome').'</h1><p>'.self::str($p, 'sub').'</p>'
            .($actions !== '' ? '<div class="pb-actions">'.$actions.'</div>' : '')
            .($note !== '' ? '<p class="pb-note">'.$note.'</p>' : '')
            .self::points($p).'</div>'
            .($hasMedia ? '<div class="pb-hero-media">'.$media.'</div>' : '')
            .'</section>';
    }

    protected function sectionFeatures(array $p): string
    {
        $cards = implode('', array_map(fn ($c) => '<div class="pb-card">'.self::img($c, 'image', (string) ($c['title'] ?? ''))
            .'<h3>'.self::e($c['title'] ?? '').'</h3><p>'.self::e($c['text'] ?? '').'</p></div>', self::rows($p, 'cards')));

        return '<section class="pb-sec">'.self::heading($p).'<div class="pb-cards">'.$cards.'</div></section>';
    }

    protected function sectionAbout(array $p): string
    {
        $img = self::img($p, 'image', (string) ($p['heading'] ?? ''));
        $heading = self::str($p, 'heading');

        return '<section class="pb-sec pb-about'.($img === '' ? ' solo' : '').'">'
            .($img !== '' ? '<div class="pb-about-media">'.$img.'</div>' : '')
            .'<div class="pb-about-text">'.self::eyebrow($p).($heading !== '' ? '<h2>'.$heading.'</h2>' : '')
            .'<p>'.nl2br(self::str($p, 'text')).'</p>'.self::points($p).self::button($p).'</div></section>';
    }

    protected function sectionProducts(array $p): string
    {
        $label = self::str($p, 'button_text', 'View');
        $cards = implode('', array_map(function ($c) use ($label) {
            $tag = self::e($c['tag'] ?? '');
            $text = trim((string) ($c['text'] ?? ''));

            return '<div class="pb-card pb-prod">'.self::img($c, 'image', (string) ($c['name'] ?? ''))
                .'<div class="pb-prod-body">'.($tag !== '' ? '<span class="pb-tag">'.$tag.'</span>' : '')
                .'<h3>'.self::e($c['name'] ?? '').'</h3>'.($text !== '' ? '<p>'.self::e($text).'</p>' : '')
                .'<div class="pb-prod-foot"><div class="pb-price">'.self::e($c['price'] ?? '').'</div>'
                .'<a class="pb-btn" href="'.self::href($c, 'url', '#').'">'.$label.'</a></div></div></div>';
        }, self::rows($p, 'items')));

        return '<section class="pb-sec">'.self::heading($p).'<div class="pb-cards pb-cards-3">'.$cards.'</div></section>';
    }

    protected function sectionPricing(array $p): string
    {
        $cards = implode('', array_map(function ($c) {
            $feats = implode('', array_map(fn ($f) => '<li>'.self::e(is_array($f) ? ($f['text'] ?? '') : $f).'</li>', (array) ($c['features'] ?? [])));
            $badge = trim((string) ($c['badge'] ?? ''));
            $period = trim((string) ($c['period'] ?? ''));
            $text = trim((string) ($c['text'] ?? ''));

            return '<div class="pb-card pb-plan'.(! empty($c['featured']) ? ' is-featured' : '').'">'
                .($badge !== '' ? '<span class="pb-tag">'.self::e($badge).'</span>' : '')
                .'<h3>'.self::e($c['name'] ?? '').'</h3>'
                .($text !== '' ? '<p class="pb-plan-text">'.self::e($text).'</p>' : '')
                .'<div class="pb-price pb-price-lg">'.self::e($c['price'] ?? '').($period !== '' ? '<small>'.self::e($period).'</small>' : '').'</div>'
                .'<ul>'.$feats.'</ul>'.self::button($c).'</div>';
        }, self::rows($p, 'plans')));
        $note = self::str($p, 'note');

        return '<section class="pb-sec">'.self::heading($p).'<div class="pb-cards pb-cards-3">'.$cards.'</div>'
            .($note !== '' ? '<p class="pb-note pb-note-center">'.$note.'</p>' : '').'</section>';
    }

    /** Numbered steps. The numbers are drawn by CSS, so reordering never breaks them. */
    protected function sectionSteps(array $p): string
    {
        $items = implode('', array_map(fn ($c) => '<li><h3>'.self::e($c['title'] ?? '').'</h3><p>'.self::e($c['text'] ?? '').'</p></li>', self::rows($p, 'items')));

        return '<section class="pb-sec pb-steps">'.self::heading($p).'<ol class="pb-steps-list">'.$items.'</ol></section>';
    }

    /** Grouped price list (menus, service prices). Falls back to one flat list. */
    protected function sectionMenu(array $p): string
    {
        $groups = self::rows($p, 'groups');
        if ($groups === [] && self::rows($p, 'items') !== []) {
            $groups = [['title' => '', 'items' => self::rows($p, 'items')]];
        }

        $html = '';
        foreach ($groups as $g) {
            $lis = '';
            foreach (self::rows($g, 'items') as $it) {
                $desc = trim((string) ($it['text'] ?? ''));
                $lis .= '<li><div class="pb-menu-line"><span class="pb-menu-name">'.self::e($it['name'] ?? '').'</span>'
                    .'<span class="pb-menu-dots"></span><span class="pb-menu-price">'.self::e($it['price'] ?? '').'</span></div>'
                    .($desc !== '' ? '<p>'.self::e($desc).'</p>' : '').'</li>';
            }
            $title = trim((string) ($g['title'] ?? ''));
            $html .= '<div class="pb-menu-group">'.($title !== '' ? '<h3>'.self::e($title).'</h3>' : '').'<ul>'.$lis.'</ul></div>';
        }

        return '<section class="pb-sec pb-menu">'.self::heading($p).'<div class="pb-menu-groups">'.$html.'</div></section>';
    }

    /** Opening hours or a class timetable: rows of day/label and time. */
    protected function sectionHours(array $p): string
    {
        $rows = implode('', array_map(fn ($r) => '<div class="pb-hours-row"><span>'.self::e($r['day'] ?? '').'</span><strong>'.self::e($r['time'] ?? '').'</strong></div>', self::rows($p, 'rows')));
        $note = self::str($p, 'note');

        return '<section class="pb-sec pb-hours">'.self::heading($p).'<div class="pb-hours-list">'.$rows.'</div>'
            .($note !== '' ? '<p class="pb-note pb-note-center">'.$note.'</p>' : '').'</section>';
    }

    protected function sectionTestimonials(array $p): string
    {
        $cards = implode('', array_map(fn ($c) => '<div class="pb-card"><p class="pb-quote">&ldquo;'.self::e($c['text'] ?? '').'&rdquo;</p><div class="pb-who"><strong>'.self::e($c['name'] ?? '').'</strong><span>'.self::e($c['role'] ?? '').'</span></div></div>', self::rows($p, 'quotes')));

        return '<section class="pb-sec pb-tinted">'.self::heading($p).'<div class="pb-cards pb-cards-3">'.$cards.'</div></section>';
    }

    protected function sectionGallery(array $p): string
    {
        $imgs = implode('', array_map(fn ($c) => '<figure>'.self::img($c, 'url', (string) ($c['alt'] ?? '')).'<figcaption>'.self::e($c['caption'] ?? '').'</figcaption></figure>', self::rows($p, 'images')));

        return '<section class="pb-sec">'.self::heading($p).'<div class="pb-gallery">'.$imgs.'</div></section>';
    }

    protected function sectionFaq(array $p): string
    {
        $items = implode('', array_map(fn ($c) => '<details><summary>'.self::e($c['q'] ?? '').'</summary><p>'.self::e($c['a'] ?? '').'</p></details>', self::rows($p, 'items')));

        return '<section class="pb-sec">'.self::heading($p).'<div class="pb-faq">'.$items.'</div></section>';
    }

    protected function sectionText(array $p): string
    {
        $t = self::str($p, 'text');
        if ($t === '' && self::str($p, 'heading') === '') {
            return '';
        }

        return '<section class="pb-sec pb-text-sec"><div class="pb-text-wrap">'.self::heading($p).'<p>'.nl2br($t).'</p></div></section>';
    }

    protected function sectionImage(array $p): string
    {
        $img = self::img($p, 'image', (string) ($p['caption'] ?? ''));
        if ($img === '') {
            return '';
        }
        $caption = trim((string) ($p['caption'] ?? ''));

        return '<section class="pb-sec pb-center"><figure class="pb-single">'.$img.($caption !== '' ? '<figcaption>'.self::e($caption).'</figcaption>' : '').'</figure></section>';
    }

    protected function sectionCta(array $p): string
    {
        $actions = self::button($p).self::button($p, 'button2_text', 'button2_url', 'pb-btn pb-btn-ghost');

        return '<section class="pb-sec pb-cta-band">'.self::eyebrow($p).'<h2>'.self::str($p, 'heading').'</h2><p>'.self::str($p, 'text').'</p>'
            .($actions !== '' ? '<div class="pb-actions">'.$actions.'</div>' : '').'</section>';
    }

    protected function sectionContact(array $p): string
    {
        $rows = '';
        foreach ([['email', 'Email'], ['phone', 'Phone'], ['whatsapp', 'WhatsApp'], ['address', 'Address'], ['hours', 'Hours']] as [$k, $label]) {
            if ($k === 'hours') {
                $lines = self::lines($p, 'hours');
                if ($lines) {
                    $rows .= '<div class="pb-contact-row"><span>'.$label.'</span><strong>'.implode('<br>', array_map(fn ($l) => self::e($l), $lines)).'</strong></div>';
                }

                continue;
            }
            $v = self::str($p, $k);
            if ($v === '') {
                continue;
            }
            if ($k === 'email') {
                $value = '<a href="mailto:'.$v.'">'.$v.'</a>';
            } elseif ($k === 'phone') {
                $value = '<a href="tel:'.preg_replace('/[^0-9+]/', '', (string) $p['phone']).'">'.$v.'</a>';
            } elseif ($k === 'whatsapp') {
                $value = self::href($p, 'whatsapp') !== '#' ? '<a href="'.self::href($p, 'whatsapp').'">Chat on WhatsApp</a>' : $v;
            } else {
                $value = $v;
            }
            $rows .= '<div class="pb-contact-row"><span>'.$label.'</span><strong>'.$value.'</strong></div>';
        }

        // Optional live contact form (creates a support ticket) + newsletter sign-up.
        $hasForm = (bool) ($p['form'] ?? false);
        $form = $hasForm ? '<div class="pb-contact-form" data-pz-contact data-show-subscribe="1"></div>' : '';
        $subscribe = ($p['newsletter'] ?? false) ? '<div data-pz-subscribe style="margin-top:18px"></div>' : '';

        return '<section class="pb-sec pb-tinted pb-contactsec">'.self::heading($p)
            .'<div class="pb-contact-grid'.($hasForm ? '' : ' solo').'"><div class="pb-contact">'.$rows.'</div>'.$form.'</div>'.$subscribe.'</section>';
    }

    /** Link-in-Bio: avatar, name, short bio and a stack of link tiles (each tile may have a small description). */
    protected function sectionLinktiles(array $p): string
    {
        $tiles = implode('', array_map(function ($l) {
            $text = trim((string) ($l['text'] ?? ''));

            return '<a class="pb-tile" href="'.self::href($l, 'url').'"><span>'.self::e($l['label'] ?? '').'</span>'
                .($text !== '' ? '<small>'.self::e($text).'</small>' : '').'</a>';
        }, self::rows($p, 'links')));
        $bio = self::str($p, 'text');

        return '<section class="pb-sec pb-links">'.self::img($p, 'image', (string) ($p['heading'] ?? ''))
            .'<h1 class="pb-links-name">'.self::str($p, 'heading', '@myname').'</h1>'
            .($bio !== '' ? '<p class="pb-links-bio">'.$bio.'</p>' : '').$tiles.'</section>';
    }

    /**
     * Live store: real products load client-side from /_pz/products, so the
     * static cache never freezes prices or stock. site-store.js does the rest.
     */
    protected function sectionStore(array $p): string
    {
        $limit = max(1, min(48, (int) ($p['limit'] ?? 12)));

        return '<section class="pb-sec" data-pz-store data-limit="'.$limit.'" data-layout="'.self::str($p, 'layout', 'grid').'"'
            .' data-buy-label="'.self::str($p, 'buy_label', 'Buy now').'"></section>';
    }

    /** Live donations: amounts, campaigns and the giving form load client-side from /_pz/donate. */
    protected function sectionDonate(array $p): string
    {
        return '<section class="pb-sec" data-pz-donate data-heading="'.self::str($p, 'heading', 'Make a gift').'" data-intro="'.self::str($p, 'intro', 'Every gift helps. Choose an amount or type your own.').'"></section>';
    }

    /** Live booking: services + availability load client-side from /_pz/services. */
    protected function sectionBooking(array $p): string
    {
        return '<section class="pb-sec" data-pz-booking data-intro="'.self::str($p, 'intro', 'Pick a service, a day and a time.').'" data-note="'.self::str($p, 'note').'"></section>';
    }

    /**
     * Full footer: brand, about, links, address, phone, email, hours, copyright.
     * A footer that only has links + text (older sites) still renders as before.
     * "{year}" in the copyright text becomes the current year.
     */
    protected function sectionFooter(array $p): string
    {
        $links = implode('', array_map(fn ($l) => '<a href="'.self::href($l, 'url').'">'.self::e($l['label'] ?? '').'</a>', self::rows($p, 'links')));
        $brand = self::str($p, 'brand');
        $about = self::str($p, 'about');
        $address = self::str($p, 'address');
        $phone = self::str($p, 'phone');
        $email = self::str($p, 'email');
        $hours = self::lines($p, 'hours');

        $copy = str_replace('{year}', date('Y'), self::str($p, 'text', '© {year} '.($brand !== '' ? html_entity_decode($brand, ENT_QUOTES, 'UTF-8') : 'My site')));

        $rich = $brand !== '' || $about !== '' || $address !== '' || $phone !== '' || $email !== '' || $hours !== [];
        if (! $rich) {
            return '<footer class="pb-footer"><div class="pb-footer-links">'.$links.'</div><p>'.$copy.'</p></footer>';
        }

        $contact = '';
        if ($address !== '') {
            $contact .= '<span>'.$address.'</span>';
        }
        if ($phone !== '') {
            $contact .= '<a href="tel:'.preg_replace('/[^0-9+]/', '', (string) $p['phone']).'">'.$phone.'</a>';
        }
        if ($email !== '') {
            $contact .= '<a href="mailto:'.$email.'">'.$email.'</a>';
        }

        $cols = '<div class="pb-footer-brand">'.($brand !== '' ? '<strong>'.$brand.'</strong>' : '').($about !== '' ? '<p>'.$about.'</p>' : '').'</div>';
        if ($links !== '') {
            $cols .= '<div class="pb-footer-col"><h4>Explore</h4>'.$links.'</div>';
        }
        if ($contact !== '') {
            $cols .= '<div class="pb-footer-col"><h4>Find us</h4>'.$contact.'</div>';
        }
        if ($hours !== []) {
            $cols .= '<div class="pb-footer-col"><h4>Opening hours</h4>'.implode('', array_map(fn ($h) => '<span>'.self::e($h).'</span>', $hours)).'</div>';
        }

        return '<footer class="pb-footer"><div class="pb-footer-grid">'.$cols.'</div><p class="pb-footer-copy">'.$copy.'</p></footer>';
    }
}
