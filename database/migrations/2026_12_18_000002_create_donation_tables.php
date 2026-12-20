<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Donations for NGO, charity and community sites (the "giving" site type). Payment runs through the seller's own provider via a mini store order. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donation_campaigns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->string('title', 190);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('goal_minor')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('donations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('site_id')->index();
            $table->uuid('campaign_id')->nullable()->index();
            $table->uuid('order_id')->nullable()->index();
            $table->string('donor_name', 190);
            $table->string('donor_email', 190)->nullable();
            $table->unsignedBigInteger('amount_minor');
            $table->string('currency', 3);
            $table->string('frequency', 10)->default('once'); // once | monthly (monthly = a reminder email each month; no automatic card charge)
            $table->boolean('anonymous')->default(false);
            $table->string('message', 500)->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending | paid | cancelled
            $table->string('method', 20)->default('online'); // online | bank
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('last_reminded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donations');
        Schema::dropIfExists('donation_campaigns');
    }
};
