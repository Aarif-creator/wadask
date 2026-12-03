<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * AI agent "permissions" — which data sources the agent is allowed to READ
 * when composing a reply. A JSON array of enabled keys (chats, knowledge,
 * saved_replies, contact, orders, catalog). NULL = legacy agent → the model's
 * canRead() falls back to the previous behaviour so existing agents are
 * byte-unchanged.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_agents', function (Blueprint $table) {
            if (!Schema::hasColumn('ai_agents', 'data_access')) {
                $table->json('data_access')->nullable()->after('use_saved_replies');
            }
        });
    }

    public function down(): void
    {
        Schema::table('ai_agents', function (Blueprint $table) {
            if (Schema::hasColumn('ai_agents', 'data_access')) {
                $table->dropColumn('data_access');
            }
        });
    }
};
