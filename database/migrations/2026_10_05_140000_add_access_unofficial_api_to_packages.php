<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * packages.access_unofficial_api — the plan toggle for the Unofficial API addon.
 *
 * The addon extension contributes `access_unofficial_api` to the plan feature
 * list (ExtensionRegistry::planFeatures()), so the admin package form renders a
 * checkbox for it and the save writes the column. The column itself was never
 * migrated, so saving ANY package 500'd with:
 *   SQLSTATE[42S22] Unknown column 'access_unofficial_api' in 'field list'.
 * Add it so the toggle persists. Matches the other access_* feature flags.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('packages') || Schema::hasColumn('packages', 'access_unofficial_api')) {
            return;
        }
        Schema::table('packages', function (Blueprint $t) {
            $t->boolean('access_unofficial_api')->default(false);
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('packages') && Schema::hasColumn('packages', 'access_unofficial_api')) {
            Schema::table('packages', function (Blueprint $t) {
                $t->dropColumn('access_unofficial_api');
            });
        }
    }
};
