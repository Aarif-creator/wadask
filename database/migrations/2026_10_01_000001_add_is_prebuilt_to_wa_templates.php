<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin "pre-built template" blueprints. A blueprint is a WaTemplate that the
 * platform admin authors once (workspace_id + user_id both NULL) but NEVER
 * submits to Meta — it has no meta_template_id. A tenant later clones it into
 * their own workspace and submits THAT copy to their own WABA for review.
 *
 * This flag distinguishes a blueprint from (a) a real tenant template and
 * (b) the existing admin GLOBAL starter pool (approved Meta templates shared
 * read-only), so blueprints can be listed on the Pre-built Templates page while
 * being kept out of the normal library and every send picker.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('wa_templates', 'is_prebuilt')) {
            Schema::table('wa_templates', function (Blueprint $table) {
                $table->boolean('is_prebuilt')->default(false)->index()->after('channel');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('wa_templates', 'is_prebuilt')) {
            Schema::table('wa_templates', function (Blueprint $table) {
                $table->dropColumn('is_prebuilt');
            });
        }
    }
};
