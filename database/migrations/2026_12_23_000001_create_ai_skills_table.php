<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ai_skills')) {
            return;
        }

        Schema::create('ai_skills', function (Blueprint $table) {
            $table->id();
            $table->string('key', 60)->nullable()->unique();
            $table->string('role', 40)->index();
            $table->string('name', 120);
            $table->longText('instructions');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_skills');
    }
};
