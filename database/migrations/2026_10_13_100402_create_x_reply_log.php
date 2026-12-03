<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Dedupe + audit log for X mention auto-replies — one row per mention seen. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('x_reply_log')) {
            return;
        }

        Schema::create('x_reply_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id')->index();
            $table->unsignedBigInteger('x_account_id')->index();
            $table->string('mention_tweet_id', 64);
            $table->string('action', 24)->default('replied'); // replied | none | error
            $table->unsignedBigInteger('rule_id')->nullable();
            $table->string('reply_tweet_id', 64)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();

            $table->unique(['x_account_id', 'mention_tweet_id'], 'x_reply_log_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('x_reply_log');
    }
};
