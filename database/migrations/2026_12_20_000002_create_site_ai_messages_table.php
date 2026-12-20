<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One shared AI conversation per website. The website details page and the page editor both read and
 * write this table, so whatever you ask in one place shows up in the other.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('site_ai_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->uuid('user_id')->index();
            $table->uuid('page_id')->nullable();
            $table->string('role', 8);                         // user | ai
            $table->string('kind', 10)->default('chat');       // chat | build | edit
            $table->string('source', 10)->default('site');     // site (details page) | editor
            $table->string('status', 10)->default('done');     // queued | working | done | failed
            $table->text('body');
            $table->json('meta')->nullable();                  // pages touched, suggestions, user message id
            $table->longText('snapshot')->nullable();          // the pages as they were before this change (for Undo)
            $table->timestamp('undone_at')->nullable();
            $table->timestamps();
            $table->index(['site_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_ai_messages');
    }
};
