<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-WORKSPACE AI-handoff settings (moved out of the global admin SystemSetting).
 * Each workspace controls, from its own AI settings, whether the AI resumes
 * automatically when a conversation is resolved, and the message the customer
 * sees when the AI hands off to a human.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $t) {
            if (! Schema::hasColumn('workspaces', 'ai_reenable_on_resolve')) {
                $t->boolean('ai_reenable_on_resolve')->default(false)->after('ai_responder_mode');
            }
            if (! Schema::hasColumn('workspaces', 'ai_handoff_customer_message')) {
                $t->text('ai_handoff_customer_message')->nullable()->after('ai_reenable_on_resolve');
            }
        });
    }

    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $t) {
            foreach (['ai_reenable_on_resolve', 'ai_handoff_customer_message'] as $c) {
                if (Schema::hasColumn('workspaces', $c)) $t->dropColumn($c);
            }
        });
    }
};
