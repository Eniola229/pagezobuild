<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The seller newsletter (each customer website's own list and campaigns).
 *
 * newsletter_subscribers was only ever created by database/sql/phase-2c.sql, never by a migration,
 * which is why "Table pagezobuild.newsletter_subscribers doesn't exist" showed up on a fresh database.
 * The platform's own blog newsletter already owns the table name newsletter_campaigns, so the seller
 * campaigns live in site_newsletter_campaigns (+ one delivery row per subscriber, sent from the queue).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('newsletter_subscribers')) {
            Schema::create('newsletter_subscribers', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->uuid('site_id')->index();
                $table->string('email', 190);
                $table->string('name', 190)->nullable();
                $table->string('source', 30)->default('site');
                $table->boolean('confirmed')->default(true);
                $table->timestamp('unsubscribed_at')->nullable();
                $table->timestamps();
                $table->unique(['site_id', 'email']);
            });
        }

        Schema::create('site_newsletter_campaigns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->uuid('user_id')->index();
            $table->string('subject', 190);
            $table->string('preheader', 190)->nullable();
            $table->longText('body');                                // cleaned HTML from the rich text editor
            $table->unsignedInteger('recipients')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->string('status', 12)->default('queued');         // queued | sending | sent | failed
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('site_newsletter_deliveries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('campaign_id')->index();
            $table->uuid('subscriber_id');
            $table->string('email', 190);
            $table->string('status', 10)->default('pending');        // pending | sending | sent | failed | skipped
            $table->string('error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['campaign_id', 'subscriber_id']);
            $table->index(['campaign_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_newsletter_deliveries');
        Schema::dropIfExists('site_newsletter_campaigns');
        // newsletter_subscribers is left alone on purpose: it may hold real subscribers.
    }
};
