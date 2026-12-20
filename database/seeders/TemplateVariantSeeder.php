<?php

namespace Database\Seeders;

use App\Models\SiteTemplate;
use Illuminate\Database\Seeder;

class TemplateVariantSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['boutique' => 'editorial', 'photographer' => 'gallery', 'salon' => 'arch'] as $key => $variant) {
            if (! $t = SiteTemplate::where('key', $key)->first()) {
                continue;
            }
            $pages = $t->pages;
            foreach ($pages as &$page) {
                if ($page['slug'] !== 'home') {
                    continue;
                }
                if ($key === 'photographer' && ! in_array('gallery', array_column($page['blocks'], 'type'), true)) {
                    array_splice($page['blocks'], 2, 0, [['id' => 'g1', 'type' => 'gallery', 'props' => ['heading' => 'Recent work', 'images' => [[], [], []]]]]);
                }
                foreach ($page['blocks'] as &$b) {
                    if ($b['type'] === 'hero') {
                        $b['props']['variant'] = $variant;
                        $b['props']['image'] = $this->pic($key);
                    }
                    if ($b['type'] === 'gallery') {
                        foreach ($b['props']['images'] as $i => $img) {
                            $b['props']['images'][$i]['url'] = $this->pic($key.'-'.($i + 1));
                        }
                    }
                    if ($key === 'boutique' && $b['type'] === 'products') {
                        foreach ($b['props']['items'] as $i => $item) {
                            $b['props']['items'][$i]['image'] = $this->pic($key.'-'.($i + 1));
                        }
                    }
                }
                unset($b);
            }
            unset($page);
            $t->update(['pages' => $pages]);
        }
    }

    private function pic(string $name): string
    {
        $path = 'vendor/pagezo/templates/'.$name.'.jpg';

        return file_exists(public_path($path)) ? asset($path) : '';
    }
}