<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per (campaign, user) recipient — the send ledger. Created up front
 * when the campaign is queued, then flipped to sent/failed by the batch job so
 * the admin sees live progress and a resend is never a double-send.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_campaign_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('email_campaign_id')->constrained('email_campaigns')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email', 191);
            $table->string('name', 191)->nullable();
            // pending | sent | failed.
            $table->string('status', 16)->default('pending');
            $table->string('error', 255)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->index(['email_campaign_id', 'status']);
            // One recipient row per user per campaign — the batch job is idempotent.
            $table->unique(['email_campaign_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_campaign_recipients');
    }
};
