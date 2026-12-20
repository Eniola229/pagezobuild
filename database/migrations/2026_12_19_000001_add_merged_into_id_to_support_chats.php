<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * support_chats was created before chat merging existed, so older databases are missing
 * merged_into_id (and possibly a few other columns the support screens read).
 * Every step checks first, so it is safe on a fresh database and on an old one.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('support_chats')) {
            return;
        }

        Schema::table('support_chats', function (Blueprint $table) {
            if (! Schema::hasColumn('support_chats', 'merged_into_id')) {
                $table->uuid('merged_into_id')->nullable()->index(); // set when an admin merges this chat into another
            }
            if (! Schema::hasColumn('support_chats', 'reopened_at')) {
                $table->timestamp('reopened_at')->nullable();
            }
            if (! Schema::hasColumn('support_chats', 'agent_present_id')) {
                $table->uuid('agent_present_id')->nullable();
            }
            if (! Schema::hasColumn('support_chats', 'agent_present_at')) {
                $table->timestamp('agent_present_at')->nullable();
            }
            if (! Schema::hasColumn('support_chats', 'user_polled_at')) {
                $table->timestamp('user_polled_at')->nullable();
            }
            if (! Schema::hasColumn('support_chats', 'last_emailed_at')) {
                $table->timestamp('last_emailed_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('support_chats') && Schema::hasColumn('support_chats', 'merged_into_id')) {
            Schema::table('support_chats', function (Blueprint $table) {
                $table->dropIndex(['merged_into_id']);
                $table->dropColumn('merged_into_id');
            });
        }
    }
};
