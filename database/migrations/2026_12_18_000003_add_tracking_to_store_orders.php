<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_orders', function (Blueprint $table) {
            $table->string('shipping_city', 120)->nullable();
            $table->string('shipping_postcode', 20)->nullable();
            $table->string('tracking_number', 80)->nullable();
            $table->string('tracking_carrier', 20)->nullable();   // dhl | fedex | other
            $table->string('tracking_status', 190)->nullable();
            $table->timestamp('tracking_checked_at')->nullable();
            $table->string('label_key', 300)->nullable();         // R2 key of the label PDF
        });
    }

    public function down(): void
    {
        Schema::table('store_orders', function (Blueprint $table) {
            $table->dropColumn(['shipping_city', 'shipping_postcode', 'tracking_number', 'tracking_carrier', 'tracking_status', 'tracking_checked_at', 'label_key']);
        });
    }
};
