<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * LinkedIn — connected accounts. One row per connected LinkedIn identity in a
 * WaDesk workspace: either the authenticated MEMBER (personal profile) or a
 * Company PAGE the member administers. The access token (~60 day) is stored
 * ENCRYPTED via the model cast. Mirrors threads_accounts.
 *
 * Posting is official (api.linkedin.com /v2/ugcPosts). There is NO LinkedIn
 * messaging/DM API for self-serve apps, so this is a publishing channel only.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('linkedin_accounts')) {
            return;
        }

        Schema::create('linkedin_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id')->index();   // WaDesk workspace
            $table->unsignedBigInteger('user_id')->nullable();     // who connected it

            // 'person' = the authenticated member's profile; 'organization' = a
            // Company Page the member admins (needs the Community Management product).
            $table->string('type', 16)->default('person')->index();

            // The authenticated member (urn:li:person:{member_id}).
            $table->string('member_id', 128)->index();
            // When type=organization: the page URN (urn:li:organization:{id}) + name.
            $table->string('org_urn', 128)->nullable();
            $table->string('org_name', 191)->nullable();

            $table->string('name', 191)->nullable();
            $table->string('profile_pic_url', 1024)->nullable();

            // ~60-day access token — encrypted at rest via the model cast.
            $table->text('access_token')->nullable();
            // Refresh token only issued to partners with programmatic refresh
            // enabled; self-serve apps re-auth instead. Encrypted via the cast.
            $table->text('refresh_token')->nullable();
            $table->timestamp('token_expires_at')->nullable();
            $table->json('scopes')->nullable();

            $table->string('status', 24)->default('connected');    // connected | expiring | expired | error
            $table->string('last_error', 500)->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamps();

            // One row per (workspace, member, type, org). A member can connect
            // their profile AND one or more of their pages.
            $table->unique(['workspace_id', 'member_id', 'type', 'org_urn'], 'linkedin_acc_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('linkedin_accounts');
    }
};
