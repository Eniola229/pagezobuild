<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 120)->primary();
            $table->longText('value')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('features', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key')->unique();
            $table->string('name');
            $table->string('description', 500)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->string('pause_message', 500)->nullable();
            $table->timestamp('resume_at')->nullable();
            $table->timestamps();
        });

        Schema::create('plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('badge', 60)->nullable();
            $table->string('description', 500)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(1);
            $table->boolean('is_free')->default(0);
            $table->unsignedInteger('monthly_price_cents')->default(0);
            $table->unsignedInteger('yearly_price_cents')->nullable();
            $table->unsignedSmallInteger('yearly_discount_percent')->default(20);
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->json('limits')->nullable();
            $table->string('bachs_monthly_product_id')->nullable();
            $table->string('bachs_monthly_trial_product_id')->nullable();
            $table->string('bachs_yearly_product_id')->nullable();
            $table->string('bachs_yearly_trial_product_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('plan_features', function (Blueprint $table) {
            $table->uuid('plan_id');
            $table->uuid('feature_id');
            $table->boolean('enabled')->default(1);
            $table->bigInteger('limit_value')->nullable();
            $table->primary(['plan_id', 'feature_id']);
        });

        Schema::create('feature_overrides', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->string('kind', 20);
            $table->string('key');
            $table->boolean('enabled')->nullable();
            $table->bigInteger('limit_value')->nullable();
            $table->string('reason', 500);
            $table->timestamp('expires_at')->nullable();
            $table->uuid('admin_id')->nullable();
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->uuid('plan_id')->index();
            $table->string('interval', 10)->default('month');
            $table->string('status', 20)->default('pending')->index();
            $table->string('source', 20)->default('bachs');
            $table->string('bachs_checkout_id')->nullable()->index();
            $table->string('bachs_subscription_id')->nullable()->unique();
            $table->string('bachs_customer_id')->nullable();
            $table->string('bachs_product_id')->nullable();
            $table->uuid('coupon_id')->nullable();
            $table->unsignedSmallInteger('coupon_cycles_remaining')->nullable();
            $table->unsignedInteger('amount_cents')->default(0);
            $table->string('currency', 3)->default('USD');
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('current_period_start')->nullable();
            $table->timestamp('current_period_end')->nullable();
            $table->timestamp('next_billed_at')->nullable();
            $table->boolean('cancel_at_period_end')->default(0);
            $table->timestamp('canceled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamp('past_due_since')->nullable();
            $table->timestamp('admin_ends_at')->nullable();
            $table->timestamp('last_event_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });

        Schema::create('subscription_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('subscription_id')->index();
            $table->string('type', 60);
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20)->nullable();
            $table->json('data')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->uuid('subscription_id')->nullable()->index();
            $table->string('bachs_invoice_id')->unique();
            $table->string('bachs_charge_id')->nullable()->index();
            $table->string('number', 40)->nullable()->unique();
            $table->string('status', 20);
            $table->string('currency', 3)->default('USD');
            $table->unsignedInteger('subtotal_cents')->default(0);
            $table->unsignedInteger('total_cents')->default(0);
            $table->unsignedInteger('amount_paid_cents')->default(0);
            $table->unsignedInteger('refunded_cents')->default(0);
            $table->timestamp('period_start')->nullable();
            $table->timestamp('period_end')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 40)->unique();
            $table->string('name', 120);
            $table->unsignedSmallInteger('percent_off')->nullable();
            $table->unsignedInteger('amount_off_cents')->nullable();
            $table->string('duration', 20)->default('once');
            $table->unsignedSmallInteger('duration_cycles')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->unsignedInteger('max_redemptions')->nullable();
            $table->unsignedInteger('times_redeemed')->default(0);
            $table->json('plan_ids')->nullable();
            $table->boolean('stackable')->default(0);
            $table->boolean('is_active')->default(1);
            $table->timestamps();
        });

        Schema::create('coupon_prices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('coupon_id')->index();
            $table->uuid('plan_id');
            $table->string('interval', 10);
            $table->string('bachs_product_id')->nullable();
            $table->string('bachs_trial_product_id')->nullable();
            $table->timestamps();
            $table->unique(['coupon_id', 'plan_id', 'interval']);
        });

        Schema::create('coupon_redemptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('coupon_id')->index();
            $table->uuid('user_id')->index();
            $table->uuid('subscription_id')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('exchange_rates', function (Blueprint $table) {
            $table->string('currency', 3)->primary();
            $table->string('rate', 40);
            $table->timestamp('fetched_at')->nullable();
        });

        Schema::create('webhook_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('provider', 30)->index();
            $table->string('event_id', 100);
            $table->string('type', 100)->index();
            $table->json('payload');
            $table->string('status', 20)->default('received')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('event_created_at')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['provider', 'event_id']);
        });

        Schema::create('subscription_reminders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('subscription_id')->index();
            $table->string('kind', 30);
            $table->string('period_ref', 40);
            $table->timestamp('created_at')->nullable();
            $table->unique(['subscription_id', 'kind', 'period_ref']);
        });

        Schema::create('legal_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('title');
            $table->uuid('current_version_id')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('legal_document_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('document_id')->index();
            $table->unsignedInteger('version');
            $table->longText('body');
            $table->string('status', 20)->default('published');
            $table->timestamp('published_at')->nullable();
            $table->uuid('created_by')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['document_id', 'version']);
        });

        Schema::create('legal_acceptances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->uuid('version_id');
            $table->string('ip', 45)->nullable();
            $table->timestamp('accepted_at')->nullable();
        });

        Schema::create('cookie_consents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('visitor_id', 64)->index();
            $table->boolean('analytics')->default(0);
            $table->boolean('marketing')->default(0);
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('tracking_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable()->index();
            $table->string('internal_event', 60)->index();
            $table->string('platform', 20)->index();
            $table->string('event_id', 64)->index();
            $table->string('payload_hash', 64)->nullable();
            $table->json('payload')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });

        Schema::create('media_assets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slot', 120)->index();
            $table->string('r2_key', 500);
            $table->string('mime', 100);
            $table->unsignedInteger('size_bytes');
            $table->string('alt')->nullable();
            $table->string('kind', 20)->default('image');
            $table->string('poster_key', 500)->nullable();
            $table->boolean('is_current')->default(0)->index();
            $table->unsignedInteger('version')->default(1);
            $table->uuid('uploaded_by')->nullable();
            $table->timestamps();
        });

        Schema::create('blog_posts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('excerpt', 500)->nullable();
            $table->longText('body');
            $table->string('cover_key', 500)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 300)->nullable();
            $table->string('author', 120)->nullable();
            $table->timestamps();
        });

        Schema::create('careers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('department', 120)->nullable();
            $table->string('location', 120)->nullable();
            $table->string('employment_type', 60)->nullable();
            $table->longText('description');
            $table->longText('requirements')->nullable();
            $table->longText('how_to_apply')->nullable();
            $table->boolean('is_open')->default(1)->index();
            $table->timestamps();
        });

        Schema::create('help_articles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('category', 80);
            $table->longText('body');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_published')->default(1)->index();
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 120);
            $table->string('email');
            $table->string('subject', 190)->nullable();
            $table->text('message');
            $table->string('ip', 45)->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('trial_used_at')->nullable();
            $table->string('bachs_customer_id')->nullable();
            $table->timestamp('sites_offline_at')->nullable();
            $table->boolean('tracking_consent')->default(0);
            $table->json('tracking_ids')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['trial_used_at', 'bachs_customer_id', 'sites_offline_at', 'tracking_consent', 'tracking_ids']);
        });

        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('help_articles');
        Schema::dropIfExists('careers');
        Schema::dropIfExists('blog_posts');
        Schema::dropIfExists('media_assets');
        Schema::dropIfExists('tracking_events');
        Schema::dropIfExists('cookie_consents');
        Schema::dropIfExists('legal_acceptances');
        Schema::dropIfExists('legal_document_versions');
        Schema::dropIfExists('legal_documents');
        Schema::dropIfExists('subscription_reminders');
        Schema::dropIfExists('webhook_events');
        Schema::dropIfExists('exchange_rates');
        Schema::dropIfExists('coupon_redemptions');
        Schema::dropIfExists('coupon_prices');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('subscription_events');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('feature_overrides');
        Schema::dropIfExists('plan_features');
        Schema::dropIfExists('plans');
        Schema::dropIfExists('features');
        Schema::dropIfExists('settings');
    }
};
