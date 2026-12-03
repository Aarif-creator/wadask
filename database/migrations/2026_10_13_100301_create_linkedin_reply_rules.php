<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LinkedIn comment auto-reply rules. A rule matches comments on the workspace's
 * published LinkedIn posts (by keyword) and replies — optionally AI-generated.
 * Mirrors threads_reply_rules / FacebookCommentRule. Needs the Community
 * Management product + the linkedin_replies plan feature.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('linkedin_reply_rules')) {
            return;
        }

        Schema::create('linkedin_reply_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id')->index();
            $table->unsignedBigInteger('linkedin_account_id')->nullable()->index(); // null = any connected account
            $table->string('post_urn', 191)->nullable();   // null = any of this account's posts

            $table->string('match_type', 16)->default('contains'); // contains | exact | any
            $table->string('keywords', 1000)->nullable();          // comma-separated

            $table->text('reply_text')->nullable();
            $table->boolean('use_ai')->default(false);
            $table->text('ai_prompt')->nullable();

            $table->boolean('active')->default(true);
            $table->unsignedInteger('matched_count')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('linkedin_reply_rules');
    }
};
