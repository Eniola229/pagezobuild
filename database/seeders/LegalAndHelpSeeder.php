<?php

namespace Database\Seeders;

use App\Models\HelpArticle;
use App\Models\LegalDocument;
use App\Models\LegalDocumentVersion;
use App\Support\Ids;
use Illuminate\Database\Seeder;

class LegalAndHelpSeeder extends Seeder
{
    public function run(): void
    {
        foreach ((require resource_path('content/legal.php')) as $def) {
            $doc = LegalDocument::firstOrCreate(['slug' => $def['slug']], ['id' => Ids::for('legal:'.$def['slug']), 'title' => $def['title'], 'sort_order' => $def['sort_order']]);

            if ($doc->wasRecentlyCreated) {
                $version = LegalDocumentVersion::create([
                    'id' => Ids::for('legal:'.$def['slug'].':1'), 'document_id' => $doc->id, 'version' => 1, 'body' => $def['body'],
                    'status' => 'published', 'published_at' => now(), 'note' => 'First version',
                ]);
                $doc->forceFill(['current_version_id' => $version->id])->save();
            }
        }

        foreach ((require resource_path('content/help.php')) as $a) {
            HelpArticle::firstOrCreate(['slug' => $a['slug']], [
                'id' => Ids::for('help:'.$a['slug']), 'title' => $a['title'], 'category' => $a['category'], 'body' => $a['body'], 'sort_order' => $a['sort_order'], 'is_published' => true,
            ]);
        }
    }
}
