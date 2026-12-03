<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * X (Twitter) plan gates on the packages table — one boolean per feature + one
 * integer per limit, mirroring the Threads / LinkedIn columns. Idempotent.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('packages')) {
            return;
        }

        Schema::table('packages', function (Blueprint $table) {
            if (! Schema::hasColumn('packages', 'access_x')) {
                $table->boolean('access_x')->nullable();
            }
            if (! Schema::hasColumn('packages', 'x_posts')) {
                $table->boolean('x_posts')->nullable();
            }
            if (! Schema::hasColumn('packages', 'x_accounts')) {
                $table->integer('x_accounts')->nullable();
            }
            if (! Schema::hasColumn('packages', 'x_scheduled_posts')) {
                $table->integer('x_scheduled_posts')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            foreach (['access_x', 'x_posts', 'x_accounts', 'x_scheduled_posts'] as $col) {
                if (Schema::hasColumn('packages', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
