<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - Notifications: in-app list, browser push subscriptions, per-user switches.
 * - site_files: documents/zips/PDFs people upload for digital products and course lessons.
 * - videos on products and courses (picked from the asset library).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->uuid('site_id')->nullable();
            $table->string('type', 40)->index();
            $table->string('source', 12)->default('system');   // system | help | blog | newsletter
            $table->string('ref', 120)->nullable();            // what it was about (a site id, article id...), used to avoid repeats
            $table->string('title', 190);
            $table->text('body');
            $table->string('url', 500)->nullable();
            $table->string('icon', 40)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('emailed_at')->nullable();
            $table->timestamp('pushed_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->string('endpoint_hash', 64)->unique();
            $table->text('endpoint');
            $table->string('p256dh', 255);
            $table->string('auth', 255);
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notify_email')->default(1);
            $table->boolean('notify_browser')->default(1);
            $table->timestamp('notify_last_at')->nullable();
            $table->timestamp('notify_last_email_at')->nullable();
        });

        Schema::create('site_files', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->string('r2_key', 500);
            $table->string('name', 255);
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->timestamps();
        });

        Schema::table('studio_items', function (Blueprint $table) {
            $table->string('size', 30)->nullable();
        });

        Schema::table('store_products', function (Blueprint $table) {
            $table->json('videos')->nullable();
        });
        Schema::table('courses', function (Blueprint $table) {
            $table->json('videos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('courses', fn (Blueprint $t) => $t->dropColumn('videos'));
        Schema::table('store_products', fn (Blueprint $t) => $t->dropColumn('videos'));
        Schema::table('studio_items', fn (Blueprint $t) => $t->dropColumn('size'));
        Schema::dropIfExists('site_files');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['notify_email', 'notify_browser', 'notify_last_at', 'notify_last_email_at']));
        Schema::dropIfExists('push_subscriptions');
        Schema::dropIfExists('app_notifications');
    }
};
