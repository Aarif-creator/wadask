<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dedupe + audit log for LinkedIn comment auto-replies — one row per comment the
 * sweeper has seen, so a comment is never replied to twice. Mirrors
 * threads_reply_log.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('linkedin_reply_log')) {
            return;
        }

        Schema::create('linkedin_reply_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id')->index();
            $table->unsignedBigInteger('linkedin_account_id')->index();
            $table->string('comment_urn', 191);
            $table->string('action', 24)->default('replied'); // replied | none | error
            $table->unsignedBigInteger('rule_id')->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->unique(['linkedin_account_id', 'comment_urn'], 'li_reply_log_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('linkedin_reply_log');
    }
};
