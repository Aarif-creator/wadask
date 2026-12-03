<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-workspace BYO LinkedIn app (client's own LinkedIn app client id + secret),
 * so a workspace can connect LinkedIn through its OWN app for white-label parity
 * with the other channels — mirrors ownThreadsApp / ownMetaApp. Secret is
 * encrypted via the Workspace model cast.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('workspaces')) {
            return;
        }

        Schema::table('workspaces', function (Blueprint $table) {
            if (! Schema::hasColumn('workspaces', 'linkedin_client_id')) {
                $table->string('linkedin_client_id', 128)->nullable();
            }
            if (! Schema::hasColumn('workspaces', 'linkedin_client_secret')) {
                $table->text('linkedin_client_secret')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            foreach (['linkedin_client_id', 'linkedin_client_secret'] as $col) {
                if (Schema::hasColumn('workspaces', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
