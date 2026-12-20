<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - The AI Studio no longer needs a website, product or course: studio items can have no site.
 * - Studio items remember what the person typed, which tool made them and which pictures went in.
 * - Courses get several pictures and a choice: students may download, or only watch/read on the site.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('studio_items', function (Blueprint $table) {
            $table->uuid('site_id')->nullable()->change();
            $table->string('tool', 20)->nullable()->after('role');
            $table->text('brief')->nullable()->after('prompt');
            $table->json('input_keys')->nullable()->after('brief');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->json('images')->nullable()->after('cover_key');
            $table->boolean('allow_download')->default(1)->after('certificate_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['images', 'allow_download']);
        });
        Schema::table('studio_items', function (Blueprint $table) {
            $table->dropColumn(['tool', 'brief', 'input_keys']);
        });
    }
};
