<?php

namespace Database\Seeders\Templates;

use App\Models\Setting;

/**
 * Small builder used by the template batch files (database/seeders/Templates/batch-*.php).
 * One Kit per template: it stamps every block with the template's "tpl" class,
 * builds the standard nav, footer and pages, and resolves pictures.
 *
 * Pictures resolve in this order:
 *   1. an admin override saved in settings as "tplimg.<file-name>"
 *   2. a real file at public/vendor/pagezo/templates/<file-name>.jpg
 *   3. a grey placeholder that shows the file name to create
 */
class Kit
{
    public const WA = 'https://wa.me/15550100100';

    public const MAIL = 'hello@example.com';

    public const PHONE = '+1 (555) 010-0100';

    public function __construct(public string $slug, public string $brand)
    {
    }

    /** One block, stamped with this template's scope class. */
    public function b(string $type, array $props): array
    {
        return ['type' => $type, 'props' => ['tpl' => $this->slug] + $props];
    }

    /** Picture URL for a file name (without extension). Finds .jpg, .jpeg, .png or .webp. $w:$h only shapes the placeholder. */
    public function pic(string $name, int $w = 4, int $h = 3): string
    {
        $override = Setting::get('tplimg.'.$name);
        if (is_string($override) && $override !== '') {
            return $override;
        }

        foreach (['jpg', 'jpeg', 'png', 'webp', 'JPG', 'JPEG', 'PNG', 'WEBP'] as $ext) {
            $relative = 'vendor/pagezo/templates/'.$name.'.'.$ext;
            if (is_file(public_path($relative))) {
                // Absolute platform URL (APP_URL includes the port locally), so it also works on seller sites on their own domains.
                $base = rtrim((string) config('app.url'), '/') ?: config('pagezo.scheme').'://'.config('pagezo.primary_domain');

                return $base.'/'.$relative;
            }
        }

        $pw = max(1, $w) * 200;
        $ph = max(1, $h) * 200;
        $label = htmlspecialchars($name.'.jpg', ENT_QUOTES, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="'.$pw.'" height="'.$ph.'" viewBox="0 0 '.$pw.' '.$ph.'">'
            .'<rect width="100%" height="100%" fill="#dfe3e8"/>'
            .'<text x="50%" y="48%" text-anchor="middle" font-family="Arial, sans-serif" font-size="'.max(18, (int) ($pw / 22)).'" fill="#3f4856">'.$label.'</text>'
            .'<text x="50%" y="56%" text-anchor="middle" font-family="Arial, sans-serif" font-size="'.max(12, (int) ($pw / 36)).'" fill="#6b7482">Replace this picture</text>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /** Standard menu links; $extra are inserted after Home. */
    public function links(array $extra = []): array
    {
        $links = [['label' => 'Home', 'url' => '/']];
        foreach ($extra as $label => $url) {
            $links[] = ['label' => $label, 'url' => $url];
        }

        return array_merge($links, [['label' => 'About', 'url' => '/about'], ['label' => 'Contact', 'url' => '/contact']]);
    }

    public function nav(array $links, ?string $ctaText = null, string $ctaUrl = '/contact'): array
    {
        return $this->b('nav', ['brand' => $this->brand, 'links' => $links, 'cta_text' => $ctaText ?? '', 'cta_url' => $ctaUrl]);
    }

    /** Full footer: brand, about, links, address, phone, email, hours, copyright. */
    public function footer(string $about, array $links, string $address, string $hours = 'Mon to Fri, 9am to 6pm; Sat, 10am to 2pm'): array
    {
        return $this->b('footer', [
            'brand' => $this->brand, 'about' => $about, 'links' => $links,
            'address' => $address, 'phone' => self::PHONE, 'email' => self::MAIL, 'hours' => $hours,
            'text' => '© {year} '.$this->brand.'. All rights reserved.',
        ]);
    }

    public function contact(string $heading, string $sub, string $address, string $hours = 'Mon to Fri, 9am to 6pm; Sat, 10am to 2pm'): array
    {
        return $this->b('contact', [
            'heading' => $heading, 'subheading' => $sub, 'email' => self::MAIL, 'phone' => self::PHONE,
            'whatsapp' => self::WA, 'address' => $address, 'hours' => $hours, 'form' => true,
        ]);
    }

    /** Home, About and Contact pages, each wrapped in the same nav and footer. */
    public function pages(array $nav, array $footer, array $home, array $about, array $contact): array
    {
        $make = fn (string $slug, string $title, array $middle) => [
            'slug' => $slug, 'title' => $title,
            'blocks' => $this->ids(array_merge([$nav], $middle, [$footer])),
        ];

        return [$make('home', 'Home', $home), $make('about', 'About', $about), $make('contact', 'Contact', $contact)];
    }

    /**
     * Any number of pages, each wrapped in the same nav and footer.
     * $pages = ['home' => ['Home', [blocks...]], 'shop' => ['Shop', [blocks...]], ...]
     */
    public function site(array $nav, array $footer, array $pages): array
    {
        $out = [];
        foreach ($pages as $slug => [$title, $blocks]) {
            $out[] = ['slug' => (string) $slug, 'title' => $title, 'blocks' => $this->ids(array_merge([$nav], $blocks, [$footer]))];
        }

        return $out;
    }

    /** A single page (Link-in-Bio templates). */
    public function onePage(string $title, array $blocks): array
    {
        return [['slug' => 'home', 'title' => $title, 'blocks' => $this->ids($blocks)]];
    }

    public function ids(array $blocks): array
    {
        $out = [];
        foreach (array_values($blocks) as $i => $block) {
            $block['id'] = 's'.($i + 1);
            $out[] = $block;
        }

        return $out;
    }
}
