<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-workspace BYO X (Twitter) app (client's own OAuth 2.0 client id + secret).
 * X is pay-per-use, so BYO is the norm — the workspace connects through its OWN
 * X app and X bills that account directly. Secret encrypted via the Workspace
 * model cast. Mirrors ownThreadsApp / ownLinkedInApp.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('workspaces')) {
            return;
        }

        Schema::table('workspaces', function (Blueprint $table) {
            if (! Schema::hasColumn('workspaces', 'x_client_id')) {
                $table->string('x_client_id', 128)->nullable();
            }
            if (! Schema::hasColumn('workspaces', 'x_client_secret')) {
                $table->text('x_client_secret')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            foreach (['x_client_id', 'x_client_secret'] as $col) {
                if (Schema::hasColumn('workspaces', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
