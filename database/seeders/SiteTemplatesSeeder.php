<?php

namespace Database\Seeders;

use App\Models\SiteTemplate;
use App\Support\Ids;
use Illuminate\Database\Seeder;

/**
 * Ready-made site templates (26 when all batches are installed).
 *
 * The template data lives in database/seeders/Templates/batch-*.php, four
 * templates per file, built with Templates\Kit. This one seeder loads every
 * batch file it finds, so adding a batch never means editing this file.
 *
 * Safe to re-run: templates are updated by key (updateOrCreate). An admin's
 * Active/Inactive choice and the uploaded preview image are kept.
 *
 * Valid categories (they match the site types): Courses, Bookings, Store,
 * Business, Portfolio, Giving, Link-in-Bio.
 *
 *   php artisan db:seed --class=SiteTemplatesSeeder
 */
class SiteTemplatesSeeder extends Seeder
{
    public const CATEGORIES = ['Courses', 'Bookings', 'Store', 'Business', 'Portfolio', 'Giving', 'Link-in-Bio'];

    public function run(): void
    {
        $files = glob(__DIR__.'/Templates/batch-*.php') ?: [];
        sort($files);

        $count = 0;
        foreach ($files as $file) {
            $build = require $file;
            foreach ($build() as $key => $template) {
                $this->save((string) $key, $template);
                $count++;
            }
        }

        // Featured templates use sort numbers 1 to 6. Boutique and Salon (managed elsewhere) move below them.
        foreach (['salon' => 21, 'boutique' => 31] as $key => $sort) {
            SiteTemplate::where('key', $key)->update(['sort_order' => $sort]);
        }

        $this->command?->info($count.' templates installed or updated.');
    }

    private function save(string $key, array $t): void
    {
        if (! in_array($t['category'], self::CATEGORIES, true)) {
            throw new \InvalidArgumentException("Template {$key} has an unknown category: {$t['category']}");
        }

        $existing = SiteTemplate::where('key', $key)->first();

        SiteTemplate::updateOrCreate(['key' => $key], [
            'id' => $existing->id ?? Ids::for('sitetemplate:'.$key),
            'name' => $t['name'],
            'category' => $t['category'],
            'description' => $t['description'],
            'theme' => $t['theme'],
            'pages' => $t['pages'],
            'is_active' => $existing->is_active ?? true,
            'sort_order' => $t['sort'],
        ]);
    }
}
