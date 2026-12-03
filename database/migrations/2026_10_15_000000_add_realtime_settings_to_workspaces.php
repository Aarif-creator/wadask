<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-workspace real-time (BYO Pusher) settings.
 *
 * ONE JSON blob holds a workspace's own Pusher/soketi/Reverb credentials so it
 * can use its OWN quota instead of the shared platform app. Stored encrypted
 * (the Workspace model casts it `encrypted:array`, same as appointment_settings),
 * because it carries the app secret. NULL / blank = the workspace keeps using the
 * platform-level Pusher app exactly as before — no behaviour change for anyone
 * who doesn't opt in. The `host/scheme/port` keys are the hooks that let a
 * workspace point at a self-hosted soketi/Reverb server later with no code change.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            if (! Schema::hasColumn('workspaces', 'realtime_settings')) {
                // TEXT, not JSON — the value is an encrypted string (encrypted:array cast).
                $table->text('realtime_settings')->nullable()->after('appointment_settings');
            }
        });
    }

    public function down(): void
    {
        Schema::table('workspaces', function (Blueprint $table) {
            if (Schema::hasColumn('workspaces', 'realtime_settings')) {
                $table->dropColumn('realtime_settings');
            }
        });
    }
};
