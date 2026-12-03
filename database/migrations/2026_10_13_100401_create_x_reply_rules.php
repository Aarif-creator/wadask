<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * X (Twitter) mention auto-reply rules. Matches tweets that mention the connected
 * account (by keyword) and replies — optionally AI-generated. Reading mentions is
 * a METERED X API call, so the sweeper polls on a hard throttle and only for
 * accounts with an active rule. Needs the x_replies plan feature.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('x_reply_rules')) {
            return;
        }

        Schema::create('x_reply_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id')->index();
            $table->unsignedBigInteger('x_account_id')->nullable()->index(); // null = any connected account

            $table->string('match_type', 16)->default('contains'); // contains | exact | any
            $table->string('keywords', 1000)->nullable();

            $table->text('reply_text')->nullable();
            $table->boolean('use_ai')->default(false);
            $table->text('ai_prompt')->nullable();

            $table->boolean('active')->default(true);
            $table->unsignedInteger('matched_count')->default(0);
            $table->string('last_seen_tweet_id', 64)->nullable();  // since_id cursor to bound reads
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('x_reply_rules');
    }
};
