<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Backfill conversations.workspace_id for LEGACY Instagram / Facebook / Telegram
 * rows created before the ingest reliably set it. A NULL workspace_id made
 * ConversationPolicy::inWorkspace() fail, so the team inbox returned
 * "403 This action is unauthorized" on assign / reply / tag for those older
 * threads — until a fresh inbound happened to backfill the column. The
 * workspace is derivable from the thread key (raw_jid):
 *   instagram → ig:<ig_user_id>:<igsid>   → instagram_accounts.ig_user_id
 *   facebook  → fb:<page_id>:<psid>        → facebook_pages.page_id
 *   telegram  → tg:<bot_db_id>:<chat_id>   → telegram_bots.id
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('conversations')) {
            return;
        }

        $rows = DB::table('conversations')
            ->whereNull('workspace_id')
            ->whereIn('channel', ['instagram', 'facebook', 'telegram'])
            ->select('id', 'channel', 'raw_jid')
            ->get();

        foreach ($rows as $r) {
            $parts = explode(':', (string) $r->raw_jid);
            if (count($parts) < 2 || $parts[1] === '') {
                continue;
            }
            $mid  = $parts[1]; // ig_user_id | page_id | telegram_bots.id
            $wsId = null;

            try {
                if ($r->channel === 'instagram' && Schema::hasTable('instagram_accounts')) {
                    $wsId = DB::table('instagram_accounts')->where('ig_user_id', $mid)->value('workspace_id');
                } elseif ($r->channel === 'facebook' && Schema::hasTable('facebook_pages')) {
                    $wsId = DB::table('facebook_pages')->where('page_id', $mid)->value('workspace_id');
                } elseif ($r->channel === 'telegram' && Schema::hasTable('telegram_bots')) {
                    $wsId = DB::table('telegram_bots')->where('id', (int) $mid)->value('workspace_id');
                }
            } catch (\Throwable $e) {
                continue;
            }

            if ($wsId) {
                DB::table('conversations')->where('id', $r->id)->update(['workspace_id' => (int) $wsId]);
            }
        }
    }

    public function down(): void
    {
        // Data backfill — not reversible.
    }
};
