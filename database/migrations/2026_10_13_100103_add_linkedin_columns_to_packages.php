<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LinkedIn plan gates on the packages table — one boolean per feature + one
 * integer per limit, mirroring the Threads columns. Idempotent (guarded per
 * column) so re-running is safe.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('packages')) {
            return;
        }

        Schema::table('packages', function (Blueprint $table) {
            if (! Schema::hasColumn('packages', 'access_linkedin')) {
                $table->boolean('access_linkedin')->nullable();
            }
            if (! Schema::hasColumn('packages', 'linkedin_posts')) {
                $table->boolean('linkedin_posts')->nullable();
            }
            if (! Schema::hasColumn('packages', 'linkedin_accounts')) {
                $table->integer('linkedin_accounts')->nullable();
            }
            if (! Schema::hasColumn('packages', 'linkedin_scheduled_posts')) {
                $table->integer('linkedin_scheduled_posts')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            foreach (['access_linkedin', 'linkedin_posts', 'linkedin_accounts', 'linkedin_scheduled_posts'] as $col) {
                if (Schema::hasColumn('packages', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
