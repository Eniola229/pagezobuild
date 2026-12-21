<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Studio creations can be edited. An edit is saved as a new version next to the
 * original (the original is never overwritten), so each edit remembers which
 * creation it came from.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('studio_items', function (Blueprint $table) {
            $table->uuid('parent_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('studio_items', function (Blueprint $table) {
            $table->dropColumn('parent_id');
        });
    }
};
