<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Batch B (Phases 4-6): store, bookings, courses, students, protected downloads, AI studio outputs. */
return new class extends Migration
{
    public function up(): void
    {
        // ---- Store -----------------------------------------------------------

        Schema::create('store_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->string('name', 120);
            $table->string('slug', 130);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['site_id', 'slug']);
        });

        Schema::create('store_products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->uuid('category_id')->nullable()->index();
            $table->string('name', 190);
            $table->string('slug', 200);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_minor')->default(0);      // minor units (kobo/cents) of the site currency
            $table->unsignedBigInteger('compare_at_minor')->nullable(); // crossed-out price
            $table->unsignedInteger('stock')->nullable();               // null = unlimited
            $table->boolean('is_digital')->default(0);
            $table->boolean('active')->default(1)->index();
            $table->string('image_key', 500)->nullable();               // R2 key
            $table->string('download_media_key', 500)->nullable();      // R2 key of the file digital buyers receive
            $table->json('images')->nullable();                         // extra R2 keys
            $table->json('options')->nullable();                        // [{name, choices:[{label, delta_minor}]}]
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['site_id', 'slug']);
        });

        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->string('name', 120);
            $table->unsignedBigInteger('fee_minor')->default(0);
            $table->boolean('active')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('discount_codes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->string('code', 60);
            $table->string('kind', 10)->default('percent'); // percent | fixed
            $table->unsignedBigInteger('value')->default(0); // percent 1-100, or minor units for fixed
            $table->unsignedInteger('max_uses')->nullable();
            $table->unsignedInteger('uses')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->boolean('active')->default(1);
            $table->timestamps();
            $table->unique(['site_id', 'code']);
        });

        Schema::create('store_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->unsignedInteger('number'); // per-site sequential, shown to the buyer
            $table->string('customer_name', 190);
            $table->string('customer_email', 190)->nullable();
            $table->string('customer_phone', 40)->nullable();
            $table->json('items'); // snapshot: [{product_id, name, price_minor, qty, options, digital}]
            $table->unsignedBigInteger('subtotal_minor')->default(0);
            $table->unsignedBigInteger('discount_minor')->default(0);
            $table->unsignedBigInteger('delivery_minor')->default(0);
            $table->unsignedBigInteger('total_minor')->default(0);
            $table->string('currency', 3)->default('NGN');
            $table->string('zone_name', 120)->nullable();
            $table->string('discount_code', 60)->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending|paid|fulfilled|cancelled
            $table->string('payment_method', 20)->default('online');   // online|bank|whatsapp|ondelivery
            $table->string('payment_provider', 20)->nullable();
            $table->string('payment_ref', 100)->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['site_id', 'number']);
        });

        // ---- Bookings ----------------------------------------------------------

        Schema::create('booking_services', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->string('name', 190);
            $table->text('description')->nullable();
            $table->unsignedInteger('duration_minutes')->default(60);
            $table->unsignedInteger('buffer_minutes')->default(0);
            $table->unsignedBigInteger('price_minor')->default(0);
            $table->unsignedTinyInteger('deposit_percent')->default(0); // 0 = pay in full
            $table->boolean('active')->default(1)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->uuid('service_id')->index();
            $table->string('customer_name', 190);
            $table->string('customer_email', 190);
            $table->string('customer_phone', 40)->nullable();
            $table->timestamp('start_at')->nullable(); 
            $table->timestamp('end_at')->nullable();
            $table->unsignedBigInteger('price_minor')->default(0);
            $table->unsignedBigInteger('deposit_minor')->default(0);
            $table->boolean('deposit_paid')->default(0);
            $table->string('payment_ref', 100)->nullable();
            $table->string('status', 20)->default('confirmed')->index(); // confirmed|cancelled|completed|no_show
            $table->text('notes')->nullable();
            $table->boolean('reminded_1')->default(0); // a day before
            $table->boolean('reminded_2')->default(0); // an hour before
            $table->timestamps();
        });

        // ---- Courses and students ----------------------------------------------

        Schema::create('site_customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->string('name', 190);
            $table->string('email', 190);
            $table->string('password');
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
            $table->unique(['site_id', 'email']);
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->string('title', 190);
            $table->string('slug', 200);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price_minor')->default(0); // 0 = free
            $table->string('cover_key', 500)->nullable();
            $table->unsignedInteger('drip_days')->default(0);      // lesson N unlocks after N * drip_days
            $table->boolean('certificate_enabled')->default(1);
            $table->boolean('published')->default(1)->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['site_id', 'slug']);
        });

        Schema::create('course_lessons', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('course_id')->index();
            $table->string('title', 190);
            $table->string('type', 10)->default('text'); // text | video | download
            $table->text('body')->nullable();
            $table->string('video_url', 500)->nullable();
            $table->string('media_key', 500)->nullable(); // R2 key for a downloadable file
            $table->boolean('free_preview')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('course_enrollments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->uuid('site_customer_id')->index();
            $table->uuid('course_id')->index();
            $table->uuid('order_id')->nullable();
            $table->string('source', 20)->default('purchase'); // purchase | free | admin
            $table->json('progress')->nullable();              // {lesson_id: completed_at}
            $table->timestamp('completed_at')->nullable();
            $table->string('certificate_number', 30)->nullable();
            $table->timestamps();
            $table->unique(['site_customer_id', 'course_id']);
        });

        // ---- Protected downloads ------------------------------------------------

        Schema::create('protected_downloads', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->uuid('site_customer_id')->nullable()->index();
            $table->uuid('order_id')->nullable();
            $table->uuid('product_id')->nullable();
            $table->uuid('lesson_id')->nullable();
            $table->string('label', 190);
            $table->string('media_key', 500);
            $table->string('token', 64)->unique();
            $table->unsignedInteger('max_downloads')->default(3);
            $table->unsignedInteger('downloads')->default(0);
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        // ---- AI studio outputs ---------------------------------------------------

        Schema::create('studio_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->uuid('user_id')->index();
            $table->string('role', 40); // video_promo | flyer_generator | marketing_copy
            $table->uuid('product_id')->nullable();
            $table->uuid('course_id')->nullable();
            $table->text('prompt')->nullable();
            $table->string('output_kind', 10); // video | image | text
            $table->string('status', 20)->default('pending')->index(); // pending|done|failed
            $table->string('r2_key', 500)->nullable();
            $table->text('text')->nullable();
            $table->uuid('ai_usage_id')->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['studio_items', 'protected_downloads', 'course_enrollments', 'course_lessons', 'courses',
            'site_customers', 'bookings', 'booking_services', 'store_orders', 'discount_codes',
            'delivery_zones', 'store_products', 'store_categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
