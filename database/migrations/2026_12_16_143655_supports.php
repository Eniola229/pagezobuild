<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Attachments on replies (JSON array of {key, mime, name, size})
        Schema::table('support_replies', function (Blueprint $table) {
            $table->json('attachments')->nullable()->after('body');
            $table->uuid('admin_id')->nullable()->index()->after('author_name');
        });

        // Attachments on the original ticket body
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->json('attachments')->nullable()->after('body');
            $table->uuid('site_customer_id')->nullable()->index()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('support_replies', function (Blueprint $table) {
            $table->dropColumn(['attachments', 'admin_id']);
        });
        Schema::table('support_tickets', function (Blueprint $table) {
            $table->dropColumn(['attachments', 'site_customer_id']);
        });
    }
};