<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
     public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->timestamp('plan_chosen_at')->nullable()->after('terms_accepted_at');
        });

        // Existing users shouldn't be forced through the picker.
        DB::table('users')->update(['plan_chosen_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('plan_chosen_at'));
    }
};
