<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Platform support: Pagezo customers talking to Pagezo support agents.
 * Separate from support_tickets / support_replies, which are the seller's own site inbox.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_chats', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->uuid('site_id')->nullable()->index();
            $table->string('subject', 190);
            $table->string('category', 40)->default('other')->index();
            $table->string('priority', 10)->default('normal')->index();
            $table->string('status', 20)->default('open')->index();
            $table->uuid('assigned_admin_id')->nullable()->index();
            $table->json('tags')->nullable();
            $table->timestamp('last_message_at')->nullable()->index();
            $table->string('last_sender_type', 10)->nullable();
            $table->unsignedInteger('user_unread')->default(0);
            $table->unsignedInteger('agent_unread')->default(0);
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('rating_comment', 1000)->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('reopened_at')->nullable();
            $table->uuid('merged_into_id')->nullable()->index(); // set when an admin merges this chat into another
            // Presence and email throttling, all written by polling.
            $table->uuid('agent_present_id')->nullable();
            $table->timestamp('agent_present_at')->nullable();
            $table->timestamp('user_polled_at')->nullable();
            $table->timestamp('last_emailed_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'last_message_at']);
            $table->index(['status', 'assigned_admin_id']);
        });

        Schema::create('support_chat_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('chat_id')->index();
            $table->string('sender_type', 10);
            $table->uuid('user_id')->nullable();
            $table->uuid('admin_id')->nullable();
            $table->string('kind', 10)->default('message');
            $table->string('event', 20)->nullable();
            $table->text('body');
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['chat_id', 'created_at']);
        });

        Schema::create('support_chat_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('chat_id')->index();
            $table->uuid('message_id')->nullable()->index();
            $table->string('uploaded_by_type', 10);
            $table->uuid('uploaded_by_id')->nullable();
            $table->string('r2_key', 500)->unique();
            $table->string('mime', 100);
            $table->string('original_name', 190);
            $table->unsignedBigInteger('size')->default(0);
            $table->timestamps();
        });

        Schema::create('support_canned_replies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title', 120);
            $table->text('body');
            $table->uuid('created_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_canned_replies');
        Schema::dropIfExists('support_chat_attachments');
        Schema::dropIfExists('support_chat_messages');
        Schema::dropIfExists('support_chats');
    }
};
