<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * workspaces.plan must be a STRING again.
 *
 * `2026_09_18_100000_make_workspace_plan_nullable` meant only to allow NULL, but
 * its raw SQL also changed the TYPE to `BIGINT UNSIGNED`. That broke every code
 * path that stores a plan SLUG rather than a package id:
 *   - WorkspacesController@store        → 'plan' => 'starter'
 *   - WorkspaceProvisioner              → 'plan' => $package->plan_id (a slug)
 *   - Workspace::freePackage/defaults   → 'starter'
 * …so creating a workspace died with:
 *   SQLSTATE[22007] 1366 Incorrect integer value: 'starter' for column `plan`.
 *
 * The column must hold EITHER a slug ('starter', 'pro', …) OR a numeric package
 * id written-as-text by the admin editor — exactly what Workspace::package()
 * reads: `Package::where('plan_id', (string) $plan)` first, then
 * `Package::find((int) $plan)`. Only VARCHAR satisfies both; BIGINT cannot store
 * a slug. Restore VARCHAR(32), keeping it NULLable (the reason the prior
 * migration existed). Existing integer values convert to their string form
 * ('5'), which package() still resolves via find((int) $plan).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('workspaces') || ! Schema::hasColumn('workspaces', 'plan')) {
            return;
        }

        try {
            DB::statement('ALTER TABLE `workspaces` MODIFY `plan` VARCHAR(32) NULL');
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::info(
                '[MIGRATION] workspaces.plan back-to-string skipped: ' . $e->getMessage()
            );
        }
    }

    public function down(): void
    {
        // Not reverted — going back to BIGINT re-introduces the slug-write crash.
    }
};
