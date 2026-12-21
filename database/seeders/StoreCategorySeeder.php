<?php

namespace Database\Seeders;

use App\Models\Site;
use App\Models\StoreCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Adds a starter set of shop categories to every site that has a store.
 * Safe to run more than once: a category whose slug already exists on that site is skipped,
 * and nothing is ever deleted or renamed.
 *
 * Run all sites:   php artisan db:seed --class=StoreCategorySeeder
 * Run one site:    SEED_SITE_ID=<site uuid> php artisan db:seed --class=StoreCategorySeeder
 */
class StoreCategorySeeder extends Seeder
{
    /** Edit this list to change the defaults. Order here is the order sellers see. */
    private const CATEGORIES = [
        // Fashion and clothing
        'Fashion',
        "Men's Clothing",
        "Women's Clothing",
        "Kids' Clothing",
        'African Wear and Ankara',
        'Traditional and Native Wear',
        'Shoes and Sandals',
        'Bags and Luggage',
        'Jewellery and Watches',
        'Fabrics and Materials',
        'Wigs and Hair Extensions',
        'Caps, Scarves and Accessories',

        // Beauty and personal care
        'Beauty and Skincare',
        'Makeup and Cosmetics',
        'Hair Care Products',
        'Perfumes and Fragrances',
        'Body Care and Soaps',
        'Nails and Lashes',
        "Men's Grooming",

        // Phones, computers and electronics
        'Electronics',
        'Phones and Tablets',
        'Phone Accessories',
        'Laptops and Computers',
        'Computer Accessories',
        'Gaming',
        'Audio, Speakers and Headphones',
        'TVs and Home Entertainment',
        'Cameras and Photography',
        'Smart Watches and Wearables',

        // Power and appliances
        'Solar and Power',
        'Generators and Inverters',
        'Home Appliances',
        'Kitchen Appliances',
        'Air Conditioners and Fans',

        // Home and living
        'Home and Kitchen',
        'Furniture',
        'Bedding and Mattresses',
        'Home Decor',
        'Lighting',
        'Cleaning and Laundry',
        'Garden and Outdoor',
        'Tools and Hardware',

        // Food and drinks
        'Food and Drinks',
        'Groceries',
        'Snacks and Sweets',
        'Baked Goods and Cakes',
        'Spices and Seasoning',
        'Fresh Produce',
        'Frozen Foods and Meat',
        'Beverages and Juices',
        'Drinks and Wine',
        'Catering and Meal Packs',

        // Health
        'Health and Wellness',
        'Vitamins and Supplements',
        'Herbal and Natural Products',
        'Medical Supplies',
        'Fitness and Gym Equipment',
        'Sportswear',

        // Kids, family and gifts
        'Kids and Babies',
        'Baby Care and Diapers',
        'Toys and Games',
        'School Supplies',
        'Gifts and Hampers',
        'Party and Event Supplies',
        'Wedding and Asoebi',

        // Books, art and learning
        'Books and Stationery',
        'Art and Crafts',
        'Printing and Branding',
        'Musical Instruments',
        'Religious Items',

        // Vehicles and industry
        'Cars and Vehicle Parts',
        'Motorcycles and Bikes',
        'Car Care and Accessories',
        'Building Materials',
        'Office Supplies',
        'Agriculture and Farm Supplies',
        'Pet Supplies',

        // Digital and services
        'Digital Products',
        'Ebooks and Guides',
        'Templates and Designs',
        'Software and Apps',
        'Gift Cards and Vouchers',

        // Catch-alls
        'New Arrivals',
        'Sale and Offers',
        'Other',
    ];

    public function run(): void
    {
        $query = Site::query();

        if ($only = env('SEED_SITE_ID')) {
            $query->whereKey($only);
        }

        $sitesDone = 0;
        $added = 0;

        $query->chunkById(100, function ($sites) use (&$sitesDone, &$added) {
            foreach ($sites as $site) {
                if (! $site->supports('store')) {
                    continue;
                }

                $existing = StoreCategory::where('site_id', $site->id)->pluck('slug')->all();
                $sort = count($existing);

                foreach (self::CATEGORIES as $name) {
                    $slug = Str::slug($name);

                    if ($slug === '' || in_array($slug, $existing, true)) {
                        continue;
                    }

                    StoreCategory::create([
                        'site_id' => $site->id,
                        'name' => $name,
                        'slug' => $slug,
                        'sort_order' => $sort++,
                    ]);

                    $existing[] = $slug;
                    $added++;
                }

                $sitesDone++;
            }
        });

        $this->command?->info("Store categories: {$added} added across {$sitesDone} site(s).");
    }
}