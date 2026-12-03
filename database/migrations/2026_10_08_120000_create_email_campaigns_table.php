<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin email campaigns — one row per broadcast the admin sends to the
 * platform's REGISTERED USERS via the admin-configured SMTP
 * (/admin/settings/mail). Recipients + per-recipient delivery state live in
 * email_campaign_recipients.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_campaigns', function (Blueprint $table) {
            $table->id();
            // Who created it (nullable so a deleted admin doesn't drop history).
            $table->foreignId('admin_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 255);
            $table->longText('body_html');
            // Announcement starter used, if any: price | terms | policy | feature | general.
            $table->string('template_key', 32)->nullable();
            // Audience: all | verified | unverified, narrowed by the date range below.
            $table->string('segment', 32)->default('all');
            $table->date('registered_from')->nullable();
            $table->date('registered_to')->nullable();
            // draft | queued | sending | sent | failed | cancelled.
            $table->string('status', 16)->default('draft');
            $table->unsignedInteger('total_recipients')->default(0);
            $table->unsignedInteger('sent_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaigns');
    }
};
