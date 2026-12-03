<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shopify expiring offline access tokens (2026 Admin API policy).
 *
 * As of 2026 Shopify issues SHORT-LIVED offline access tokens that must be
 * rotated with a refresh token — non-expiring tokens are rejected with a 403.
 * These columns let us store the refresh token + both expiries so the app can
 * refresh the access token before it lapses. All nullable: a store connected
 * with a legacy non-expiring token (custom apps are unaffected) keeps
 * token_expires_at = null and is never refreshed, so nothing changes for it.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shopify_integrations', function (Blueprint $table) {
            if (! Schema::hasColumn('shopify_integrations', 'refresh_token')) {
                $table->text('refresh_token')->nullable()->after('access_token');
            }
            if (! Schema::hasColumn('shopify_integrations', 'token_expires_at')) {
                $table->timestamp('token_expires_at')->nullable()->after('refresh_token');
            }
            if (! Schema::hasColumn('shopify_integrations', 'refresh_token_expires_at')) {
                $table->timestamp('refresh_token_expires_at')->nullable()->after('token_expires_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shopify_integrations', function (Blueprint $table) {
            foreach (['refresh_token', 'token_expires_at', 'refresh_token_expires_at'] as $col) {
                if (Schema::hasColumn('shopify_integrations', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
