<?php

namespace Database\Seeders;

use App\Models\SiteTemplate;
use Illuminate\Database\Seeder;

class TemplateDesignSeeder extends Seeder
{
    public function run(): void
    {
        $sans = "'Plus Jakarta Sans', system-ui, sans-serif";
        $serif = "Georgia, 'Times New Roman', serif";

        // accent, background, text, heading, band, card, heading font, radius, hero
        $looks = [
            'scholar'        => ['#0f766e','#fbfdfc','#24403d','#0b2b28','#e6f4f1','#ffffff',$sans,'16px','split'],
            'academy'        => ['#2563eb','#ffffff','#27324a','#0b1b45','#eaf1ff','#ffffff',$sans,'24px','split'],
            'salon'          => ['#b83266','#fff9f7','#4a3339','#3b1525','#fcebe8','#ffffff',$serif,'28px','cover'],
            'consultant'     => ['#1f3a5f','#faf9f6','#333a44','#101828','#efece5','#ffffff',$serif,'4px','split'],
            'boutique'       => ['#111111','#f7f3ee','#3a332d','#111111','#ece4da','#ffffff',$serif,'0px','cover'],
            'digital-shelf'  => ['#047857','#f6fbf8','#263b33','#06291f','#e3f3ea','#ffffff',$sans,'14px','split'],
            'corporate'      => ['#1d4ed8','#ffffff','#334155','#0f172a','#f1f5f9','#ffffff',$sans,'8px','cover'],
            'local-service'  => ['#d97706','#fffdf8','#3f3528','#1f1708','#fdf1da','#ffffff',$sans,'12px','split'],
            'designer'       => ['#a78bfa','#0e0c15','#cfcbdc','#ffffff','#1a1726','#1a1726',$sans,'20px','split'],
            'photographer'   => ['#e7d3a8','#0b0b0b','#c9c6c0','#f7f4ee','#171717','#171717',$serif,'0px','cover'],
            'charity'        => ['#15803d','#fcfdf9','#2f3d30','#102a14','#ebf5e4','#ffffff',$sans,'22px','cover'],
            'community-fund' => ['#0369a1','#ffffff','#2b3d4f','#08283f','#e5f4fc','#ffffff',$sans,'18px','split'],
            'creator-bio'    => ['#f472b6','#130f1f','#e9e4f5','#ffffff','#241d38','#241d38',$sans,'999px','center'],
            'shop-bio'       => ['#c2410c','#fff7ed','#43302a','#2a140a','#ffedd5','#ffffff',$sans,'20px','center'],
        ];

        foreach (SiteTemplate::whereIn('key', array_keys($looks))->get() as $t) {
            [$accent, $bg, $text, $head, $band, $card, $font, $radius, $layout] = $looks[$t->key];
            $dark = in_array($t->key, ['designer', 'photographer', 'creator-bio'], true);
            $pages = $t->pages;

            foreach ($pages as &$page) {
                foreach ($page['blocks'] as &$b) {
                    if ($b['type'] === 'hero') {
                        $b['props']['layout'] = $layout;
                        $b['props']['image'] = $this->pic($t->key);
                    }
                    if ($b['type'] === 'gallery') {
                        foreach ($b['props']['images'] as $i => &$img) {
                            $img['url'] = $this->pic($t->key.'-'.($i + 1));
                        }
                        unset($img);
                    }
                    foreach (['items', 'plans'] as $list) {
                        foreach ($b['props'][$list] ?? [] as $i => $row) {
                            if (isset($row['price'])) {
                                $b['props'][$list][$i]['price'] = str_replace('#', '₦', $row['price']);
                            }
                        }
                    }
                }
                unset($b);

                $headings = array_column(array_column($page['blocks'], 'props'), 'heading');
                if ($page['slug'] === 'home' && $t->category !== 'Link-in-Bio' && ! in_array('How it works with us', $headings, true)) {
                    array_splice($page['blocks'], -2, 0, $this->extras($t->category));
                    foreach ($page['blocks'] as $i => &$b) {
                        $b['id'] = 's'.($i + 1);
                    }
                    unset($b);
                }
            }
            unset($page);

            $t->update(['pages' => $pages, 'theme' => [
                'color_bg' => $bg, 'color_text' => $text, 'color_heading' => $head,
                'color_accent' => $accent, 'color_accent_text' => $dark ? '#111111' : '#ffffff',
                'color_band' => $band, 'color_card' => $card, 'color_cta' => $dark ? $band : $head,
                'font_heading' => $font, 'font_body' => "'Inter', system-ui, sans-serif",
                'radius' => $radius, 'width' => '1180px',
            ]]);
        }
    }

    private function pic(string $name): string
    {
        $path = 'vendor/pagezo/templates/'.$name.'.jpg';

        return file_exists(public_path($path)) ? asset($path) : '';
    }

    private function extras(string $category): array
    {
        [$a, $b, $c] = match ($category) {
            'Courses' => ['Choose a course', 'Enrol and pay', 'Start learning'],
            'Bookings' => ['Pick a service', 'Choose a time', 'Come and relax'],
            'Store' => ['Browse the shop', 'Pay your way', 'Receive your order'],
            'Giving' => ['Choose a cause', 'Give securely', 'See the impact'],
            default => ['Send a message', 'Agree the plan', 'Get it done'],
        };

        return [
            ['type' => 'features', 'props' => ['heading' => 'How it works with us', 'subheading' => 'Three simple steps.', 'cards' => [
                ['title' => '1. '.$a, 'text' => 'See what we offer and pick what fits you.', 'image' => ''],
                ['title' => '2. '.$b, 'text' => 'A quick, clear process with no surprises.', 'image' => ''],
                ['title' => '3. '.$c, 'text' => 'We keep you updated from start to finish.', 'image' => ''],
            ]]],
            ['type' => 'faq', 'props' => ['heading' => 'Good to know', 'items' => [
                ['q' => 'How do I pay?', 'a' => 'Add your payment options here.'],
                ['q' => 'How do I reach you?', 'a' => 'Use the contact page or message us on WhatsApp.'],
            ]]],
        ];
    }
}