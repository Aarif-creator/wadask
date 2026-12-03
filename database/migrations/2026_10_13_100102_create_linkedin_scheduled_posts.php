<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LinkedIn composer/scheduler posts. One row per composed or scheduled share,
 * published by LinkedInScheduledPostSweeper through the official /v2/ugcPosts
 * API. Column names mirror threads_scheduled_posts / instagram_scheduled_posts
 * so SocialPostAggregator normalises it the same way for the unified calendar.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('linkedin_scheduled_posts')) {
            return;
        }

        Schema::create('linkedin_scheduled_posts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id')->index();
            $table->unsignedBigInteger('linkedin_account_id')->index();

            $table->string('media_type', 16)->default('text');    // text | image | video | article
            $table->text('text')->nullable();                     // shareCommentary
            $table->string('link_url', 1024)->nullable();         // ARTICLE shares
            $table->string('image_url', 1024)->nullable();        // public URL (display / aggregator)
            $table->string('video_url', 1024)->nullable();        // public URL (display / aggregator)
            $table->string('media_path', 1024)->nullable();       // storage-relative path (binary upload to LinkedIn)
            $table->string('visibility', 16)->default('PUBLIC');  // PUBLIC | CONNECTIONS

            $table->timestamp('scheduled_at')->nullable()->index();
            $table->string('status', 16)->default('scheduled');   // scheduled | processing | published | failed
            $table->boolean('pending')->default(false);           // sweeper claim flag (in-flight)
            $table->string('provider_post_urn', 191)->nullable(); // urn:li:share:... / ugcPost urn
            $table->string('last_error', 500)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('linkedin_scheduled_posts');
    }
};
