<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bachs_products', function (Blueprint $table) {
            $table->id();
            $table->string('mode', 10);                 // sandbox or live (products do not carry over between them)
            $table->string('product_key', 64);          // fingerprint of plan + interval + price + trial + variant
            $table->string('plan_id', 40)->nullable()->index();
            $table->string('interval', 5);
            $table->string('kind', 20)->default('plan'); // plan, trial, coupon
            $table->unsignedInteger('amount_cents');
            $table->unsignedSmallInteger('trial_days')->default(0);
            $table->string('bachs_product_id', 80);
            $table->timestamps();

            $table->unique(['mode', 'product_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bachs_products');
    }
};
