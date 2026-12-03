<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan feature columns for three features that were enforced at runtime
 * (PlanLimitGuard) but had NO packages column — so the plan gate read the
 * "granted" fallback and the feature was ALWAYS on for every plan, with no way
 * for an admin to disable it:
 *   - access_whatsapp_warmer   WarmerController (WhatsApp warm-up)
 *   - ai_voice_reply           AiVoiceReplyService (AI voice auto-reply)
 *   - access_campaign_followups WaCampaignsController (campaign follow-ups)
 *
 * Default TRUE on purpose: these features are already live-granted everywhere
 * today (via the missing-column fallback), so defaulting to false here would
 * silently strip them from every existing paying workspace on deploy. TRUE
 * preserves the current state; an admin can now switch them OFF per plan —
 * which is exactly the control that was missing.
 */
return new class extends Migration {
    private array $cols = [
        'access_whatsapp_warmer',
        'ai_voice_reply',
        'access_campaign_followups',
    ];

    public function up(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            foreach ($this->cols as $c) {
                if (! Schema::hasColumn('packages', $c)) {
                    $table->boolean($c)->default(true)->after('access_ai_custom_model');
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            foreach ($this->cols as $c) {
                if (Schema::hasColumn('packages', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
