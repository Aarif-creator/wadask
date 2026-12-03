<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * X (Twitter) — connected accounts. One row per X account linked to a WaDesk
 * workspace. OAuth 2.0 (Authorization Code + PKCE). Access tokens are SHORT
 * (~2h) so a refresh token (requires the offline.access scope) is stored and
 * refreshed on a tight runway. Both tokens encrypted at rest via the cast.
 *
 * X is pay-per-use (since Feb 2026) so connecting is BYO-app: the workspace /
 * platform supplies its OWN X developer keys and X bills that account directly.
 * Publishing only — DMs are metered and redundant next to the existing inbox.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('x_accounts')) {
            return;
        }

        Schema::create('x_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id')->index();
            $table->unsignedBigInteger('user_id')->nullable();

            $table->string('x_user_id', 64)->index();
            $table->string('username', 191)->nullable();
            $table->string('name', 191)->nullable();
            $table->string('profile_image_url', 1024)->nullable();

            $table->text('access_token')->nullable();      // ~2h — encrypted
            $table->text('refresh_token')->nullable();      // offline.access — encrypted
            $table->timestamp('token_expires_at')->nullable();
            $table->json('scopes')->nullable();

            $table->string('status', 24)->default('connected');  // connected | expired | error
            $table->string('last_error', 500)->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'x_user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('x_accounts');
    }
};
