<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('studio_items', function (Blueprint $table) {
            $table->unsignedSmallInteger('duration_seconds')->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->json('segments')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('studio_items', function (Blueprint $table) {
            $table->dropColumn(['duration_seconds', 'size_bytes', 'segments']);
        });
    }
};
