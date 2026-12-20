<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Batch A (Phases 2 and 3): seller sites, pages, domains, media library, templates, AI routing and usage. */
return new class extends Migration
{
    public function up(): void
    {
        // One seller website.
        Schema::create('sites', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->string('name', 120);
            $table->string('slug', 60)->unique();
            $table->string('site_type', 30)->default('business')->index(); // store|services|courses|business|portfolio|giving|linkinbio
            $table->string('status', 20)->default('draft')->index();       // draft|published|suspended
            $table->string('admin_status', 20)->default('active')->index(); // active|suspended (admin pause)
            // Shared Design Tokens: colours, fonts, radius. Edited in the editor, applied to every page.
            $table->json('theme')->nullable();
            // Site-wide settings: whatsapp number, custom head/body code, link-in-bio links, etc.
            $table->json('settings')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('published_version')->default(0);
            $table->timestamps();
        });

        // Pages inside a site. Blocks are section JSON so the editor, the renderer and the AI all speak the same shape.
        Schema::create('site_pages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->string('slug', 120); // home, about, store, contact, link-in-bio page uses its own slug
            $table->string('title', 160);
            $table->json('blocks')->nullable();       // [{type, props, id}] — the starting structure (templates and AI fill this)
            $table->longText('content_html')->nullable();  // the real page body once it has been edited; wins over blocks
            $table->text('content_css')->nullable();       // page CSS from the editor
            $table->json('locked_blocks')->nullable(); // ids of pinned/locked sections the AI may not touch
            $table->string('seo_title', 200)->nullable();
            $table->string('seo_description', 300)->nullable();
            // Per-page custom code (designated tracking slots). Rendered only on this page.
            $table->text('custom_head')->nullable();
            $table->text('custom_body_end')->nullable();
            $table->boolean('is_home')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();
            $table->unique(['site_id', 'slug']);
        });

        // Custom domains. Driver is a config choice: cloudflare_for_saas | cpanel_addon | manual.
        Schema::create('site_domains', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->string('host')->unique();
            $table->string('driver', 30)->default('cloudflare_for_saas');
            $table->string('status', 20)->default('pending')->index(); // pending|active|failed
            $table->string('ssl_state', 20)->default('pending');       // pending|active|failed
            $table->string('verify_token', 64);
            $table->json('meta')->nullable(); // driver-specific: CF custom hostname id, instructions shown, etc.
            $table->boolean('is_primary')->default(0);
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('last_check_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();
        });

        // Every seller's own media library (pictures and videos for their pages).
        Schema::create('site_media', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->string('r2_key', 500);
            $table->string('mime', 100);
            $table->unsignedInteger('size_bytes');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('alt', 255)->nullable();
            $table->string('kind', 20)->default('image');
            $table->timestamps();
        });

        // Starter templates (2 per category, seeded). Blocks JSON is the same shape pages use.
        Schema::create('site_templates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key')->unique();
            $table->string('name', 120);
            $table->string('category', 40)->index(); // Courses, Bookings, Store, Business, Portfolio, Giving, Link-in-Bio
            $table->string('description', 300)->nullable();
            $table->json('theme')->nullable();
            $table->json('pages')->nullable(); // [{slug,title,blocks}]
            $table->boolean('is_active')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Models the owner plugged in (Admin > AI Models). No provider keys here, they live encrypted in settings.
        Schema::create('ai_models', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('label', 120);
            $table->string('provider', 30)->index();
            $table->string('model_id', 120); // the provider's own model name
            $table->string('kind', 10)->default('chat'); // chat|image|video|audio
            // Cost fields are the owner's own estimates, used to turn spend into credits.
            $table->unsignedInteger('input_cost_micro_usd_per_1k')->default(0);  // micro-USD (1e-6) per 1k input tokens
            $table->unsignedInteger('output_cost_micro_usd_per_1k')->default(0); // micro-USD per 1k output tokens
            $table->unsignedInteger('cost_micro_usd_per_call')->default(0);      // flat per call (images, videos, audio)
            $table->unsignedInteger('credit_cost')->default(1);                  // credits charged per successful call
            $table->boolean('is_active')->default(1)->index();
            $table->boolean('is_custom')->default(0); // true when the owner added it themselves
            $table->timestamps();
        });

        // Which model each role uses: primary and fallback.
        Schema::create('ai_role_assignments', function (Blueprint $table) {
            $table->string('role', 40)->primary();
            $table->uuid('primary_model_id')->nullable()->index();
            $table->uuid('fallback_model_id')->nullable()->index();
            $table->timestamps();
        });

        // One row per AI call: reservation, spend, refund, errors.
        Schema::create('ai_usage', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->uuid('site_id')->nullable()->index();
            $table->string('role', 40)->index();
            $table->uuid('model_id')->nullable();
            $table->string('provider', 30)->nullable();
            $table->string('status', 20)->default('reserved')->index(); // reserved|success|failed|refunded
            $table->unsignedInteger('credits_reserved')->default(0);
            $table->unsignedInteger('credits_spent')->default(0);
            $table->unsignedInteger('tokens_in')->default(0);
            $table->unsignedInteger('tokens_out')->default(0);
            $table->unsignedInteger('usd_micro_cost')->default(0);
            $table->string('summary', 190)->nullable();
            $table->string('month_key', 7)->nullable()->index(); // 2026-12, for monthly counters
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usage');
        Schema::dropIfExists('ai_role_assignments');
        Schema::dropIfExists('ai_models');
        Schema::dropIfExists('site_templates');
        Schema::dropIfExists('site_media');
        Schema::dropIfExists('site_domains');
        Schema::dropIfExists('site_pages');
        Schema::dropIfExists('sites');
    }
};
