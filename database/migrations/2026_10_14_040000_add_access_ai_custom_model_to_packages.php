<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plan feature: "Custom AI model endpoint".
 *
 * Gates whether a workspace may select the admin's CUSTOM provider (an
 * OpenAI-compatible endpoint + key the admin configures on /admin/api-keys).
 * Off by default — a parallel, higher-plan feature to allow_byok_ai_keys, so
 * only premium plans can point AI agents at an arbitrary external endpoint.
 *
 * Backfill: any plan that already grants "Bring your own AI keys" is a premium
 * plan, so it also gets the custom-endpoint feature on — a sensible default the
 * admin can still turn off per plan.
 */
return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasColumn('packages', 'access_ai_custom_model')) {
            Schema::table('packages', function (Blueprint $table) {
                $table->boolean('access_ai_custom_model')->default(false)->after('allow_byok_ai_keys');
            });
        }

        // Premium plans (those already allowing BYOK) get it on by default.
        if (Schema::hasColumn('packages', 'allow_byok_ai_keys')) {
            DB::table('packages')->where('allow_byok_ai_keys', true)
                ->update(['access_ai_custom_model' => true]);
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('packages', 'access_ai_custom_model')) {
            Schema::table('packages', function (Blueprint $table) {
                $table->dropColumn('access_ai_custom_model');
            });
        }
    }
};
