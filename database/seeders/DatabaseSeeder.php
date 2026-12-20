<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
        $this->call(FeaturesAndPlansSeeder::class);
        $this->call(LegalAndHelpSeeder::class);
        $this->call(AiModelsSeeder::class);
        $this->call(SiteTemplatesSeeder::class);
    }
}
