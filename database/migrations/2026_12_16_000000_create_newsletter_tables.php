<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('newsletter_campaigns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('blog_post_id', 36)->index(); // fits bigint or uuid post ids
            $table->string('created_by', 36)->nullable();
            $table->string('subject', 190);
            $table->string('intro', 1000)->nullable();
            $table->string('format', 10)->default('full'); // full | excerpt
            $table->string('status', 12)->default('preparing'); // preparing | ready
            $table->timestamps();
        });

        Schema::create('newsletter_deliveries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('newsletter_campaign_id')->constrained()->cascadeOnDelete();
            $table->string('blog_post_id', 36);
            $table->uuid('user_id');
            $table->string('status', 10)->default('pending'); // pending | sending | sent | failed | skipped
            $table->string('error', 500)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            // A person can never be sent the same post twice.
            $table->unique(['blog_post_id', 'user_id']);
            $table->index(['newsletter_campaign_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_deliveries');
        Schema::dropIfExists('newsletter_campaigns');
    }
};