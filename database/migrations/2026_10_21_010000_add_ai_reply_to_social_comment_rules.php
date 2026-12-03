<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AI comment replies: Facebook comment rules gain use_ai + ai_prompt (Threads,
 * LinkedIn and X already had them), and all four gain ai_agent_id so a rule
 * can answer AS a team-inbox AI agent (knowledge base, catalog, web search).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('facebook_comment_rules')) {
            Schema::table('facebook_comment_rules', function (Blueprint $table) {
                if (! Schema::hasColumn('facebook_comment_rules', 'use_ai')) $table->boolean('use_ai')->default(false);
                if (! Schema::hasColumn('facebook_comment_rules', 'ai_prompt')) $table->text('ai_prompt')->nullable();
            });
        }
        foreach (['facebook_comment_rules', 'threads_reply_rules', 'linkedin_reply_rules', 'x_reply_rules'] as $t) {
            if (Schema::hasTable($t) && ! Schema::hasColumn($t, 'ai_agent_id')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->unsignedBigInteger('ai_agent_id')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['facebook_comment_rules', 'threads_reply_rules', 'linkedin_reply_rules', 'x_reply_rules'] as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'ai_agent_id')) {
                Schema::table($t, fn (Blueprint $table) => $table->dropColumn('ai_agent_id'));
            }
        }
        if (Schema::hasTable('facebook_comment_rules')) {
            Schema::table('facebook_comment_rules', function (Blueprint $table) {
                foreach (['use_ai', 'ai_prompt'] as $c) {
                    if (Schema::hasColumn('facebook_comment_rules', $c)) $table->dropColumn($c);
                }
            });
        }
    }
};
