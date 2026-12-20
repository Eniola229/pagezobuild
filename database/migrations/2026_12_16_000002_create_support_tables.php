<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Batch C (Phase 7): reviews, support tickets, newsletters. Plus the order review token. */
return new class extends Migration
{
    public function up(): void
    {
        // Real-buyer reviews: the buyer gets a private review link in the paid-order email.
        Schema::table('store_orders', function (Blueprint $table) {
            $table->string('review_token', 64)->nullable()->index()->after('notes');
        });

        Schema::create('product_reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->uuid('product_id')->index();
            $table->uuid('order_id')->nullable();
            $table->uuid('site_customer_id')->nullable();
            $table->string('author_name', 190);
            $table->unsignedTinyInteger('rating'); // 1-5, real buyers only
            $table->text('body');
            $table->string('status', 20)->default('pending')->index(); // pending|published|rejected
            $table->timestamps();
        });

        // Support: the seller site's contact form becomes a ticket; the seller answers here.
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->string('name', 190);
            $table->string('email', 190);
            $table->string('phone', 40)->nullable();
            $table->string('subject', 190);
            $table->text('body');
            $table->string('status', 20)->default('open')->index(); // open|answered|closed
            $table->uuid('assigned_admin_id')->nullable()->index();
            $table->timestamp('last_reply_at')->nullable();
            $table->timestamps();
        });

        Schema::create('support_replies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('ticket_id')->index();
            $table->string('author_name', 190);
            $table->boolean('by_seller')->default(1);
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['support_replies', 'support_tickets', 'product_reviews'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('store_orders', function (Blueprint $table) {
            $table->dropIndex(['review_token']);
            $table->dropColumn('review_token');
        });
    }
};
