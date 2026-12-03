<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * X (Twitter) composer/scheduler posts. One row per composed or scheduled post,
 * published by XScheduledPostSweeper through POST /2/tweets (media uploaded via
 * the chunked /2/media/upload flow first). Column names mirror the Threads /
 * LinkedIn scheduled-post tables so SocialPostAggregator normalises it the same.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('x_scheduled_posts')) {
            return;
        }

        Schema::create('x_scheduled_posts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id')->index();
            $table->unsignedBigInteger('x_account_id')->index();

            $table->string('media_type', 16)->default('text');   // text | image | video
            $table->text('text')->nullable();                    // tweet body (<=280)
            $table->string('image_url', 1024)->nullable();       // public URL (display / aggregator)
            $table->string('video_url', 1024)->nullable();
            $table->string('media_path', 1024)->nullable();      // storage-relative path (binary upload to X)

            $table->timestamp('scheduled_at')->nullable()->index();
            $table->string('status', 16)->default('scheduled');  // scheduled | processing | published | failed
            $table->boolean('pending')->default(false);          // sweeper claim flag (in-flight)
            $table->string('provider_tweet_id', 64)->nullable(); // published tweet id
            $table->string('last_error', 500)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('x_scheduled_posts');
    }
};
