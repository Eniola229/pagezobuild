<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Batch D: product variants (size/colour/SKU/stock) and carrier shipping (Shipbubble) on orders. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_products', function (Blueprint $table) {
            $table->string('sku', 60)->nullable()->after('name');
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('product_id')->index();
            $table->string('name', 190);                        // "Large / Blue"
            $table->string('sku', 60)->nullable();
            $table->bigInteger('price_delta_minor')->default(0); // signed: variants can discount
            $table->unsignedInteger('stock')->nullable();        // null = follow the product stock
            $table->boolean('active')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('store_orders', function (Blueprint $table) {
            $table->string('shipping_carrier', 40)->nullable()->after('zone_name');
            $table->text('shipping_address')->nullable()->after('shipping_carrier');
            $table->string('shipping_address_code', 20)->nullable()->after('shipping_address');
            $table->string('shipping_state', 80)->nullable()->after('shipping_address_code');
            $table->string('shipping_country', 80)->nullable()->after('shipping_state');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
        Schema::table('store_products', function (Blueprint $table) {
            $table->dropColumn('sku');
        });
        Schema::table('store_orders', function (Blueprint $table) {
            $table->dropColumn(['shipping_carrier', 'shipping_address', 'shipping_address_code', 'shipping_state', 'shipping_country']);
        });
    }
};
