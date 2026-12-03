<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Native email channel — a workspace's connected mailbox, plus the Message-ID
 * ledger that dedupes and threads its mail.
 *
 * Email is unlike every other channel here: there is no send API and no webhook,
 * so this stores the credentials of a mail ACCOUNT rather than an app token. The
 * channel signs in as the mailbox over IMAP to read and SMTP to send, the way a
 * desktop mail client does. An app password grants full read/write access to the
 * mailbox until revoked, so the credential column is encrypted at rest by the
 * model (App\Casts\SafeEncrypted).
 *
 * This replaces the external MailTrixy bridge (workspace_email_accounts, a thin
 * mirror row) with a real in-app transport. The two coexist: an existing
 * MailTrixy-mirrored account keeps working, new connects land here.
 *
 * Shape follows telegram_bots / wa_provider_configs — a dedicated per-channel
 * table, because a mailbox carries far more than a phone number.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('email_accounts')) {
            Schema::create('email_accounts', function (Blueprint $table) {
                $table->id();

                $table->unsignedBigInteger('workspace_id')->index();
                $table->unsignedBigInteger('connected_by')->nullable();

                // Which tile the operator picked: gmail, exchange, yahoo, zoho,
                // icloud, aol, proton, fastmail, gmx, yandex, mailru, other.
                $table->string('provider', 32)->default('other');

                // 'password' (app password over LOGIN) | 'xoauth2' (OAuth bearer,
                // Phase 3). The columns exist now so OAuth is a feature, not a
                // migration, later.
                $table->string('auth_method', 16)->default('password');
                $table->string('oauth_provider', 32)->nullable();
                $table->text('oauth_access_token')->nullable();
                $table->text('oauth_refresh_token')->nullable();
                $table->timestamp('oauth_expires_at')->nullable();
                $table->text('oauth_scopes')->nullable();

                $table->string('email_address', 191);
                $table->string('display_name', 191)->nullable();

                // Encrypted by the model. Nullable because an OAuth mailbox has
                // no password at all.
                $table->text('app_password')->nullable();

                $table->string('imap_host', 191);
                $table->unsignedSmallInteger('imap_port')->default(993);
                // ssl = implicit TLS, starttls = upgrade after connecting. There
                // is deliberately no 'none': a mail password never goes on a
                // plaintext socket.
                $table->string('imap_encryption', 16)->default('ssl');

                $table->string('smtp_host', 191);
                $table->unsignedSmallInteger('smtp_port')->default(465);
                $table->string('smtp_encryption', 16)->default('ssl');

                // Login name when it is NOT the address — cPanel mailboxes,
                // SES/SendGrid relays and ProtonMail Bridge all need this, and
                // they are exactly the hosts the "Custom IMAP/SMTP" tile serves.
                $table->string('imap_username', 191)->nullable();
                $table->string('smtp_username', 191)->nullable();

                // Off ONLY for a self-signed certificate on a host that cannot
                // have a real one (Bridge on localhost, an internal server). The
                // client refuses to honour this for a public host.
                $table->boolean('verify_tls')->default(true);

                $table->string('mailbox', 64)->default('INBOX');
                $table->json('folders')->nullable();

                // Per-folder watermark. IMAP UIDs are scoped to a folder, so one
                // column cannot describe two folders. `uid` walks FORWARD for new
                // mail; `backfill_uid` walks BACKWARD through history.
                $table->json('folder_state')->nullable();

                $table->boolean('active')->default(true);

                // Import history on connect, and how far back. 0 = live mail only.
                $table->unsignedSmallInteger('backfill_days')->default(0);

                $table->timestamp('connected_at')->nullable();
                $table->timestamp('last_polled_at')->nullable();
                $table->timestamp('last_inbound_at')->nullable();
                $table->text('last_error')->nullable();

                // THE POLL LOCK, claimed atomically before a poll starts.
                $table->timestamp('polling_at')->nullable();

                $table->timestamps();

                $table->unique(['workspace_id', 'email_address'], 'email_acct_ws_address_unique');
                $table->index(['active', 'last_polled_at'], 'email_acct_poll_due_idx');
            });
        }

        if (! Schema::hasTable('email_message_ids')) {
            Schema::create('email_message_ids', function (Blueprint $table) {
                $table->id();

                $table->unsignedBigInteger('workspace_id');
                $table->unsignedBigInteger('mailbox_id')->nullable()->index();
                $table->unsignedBigInteger('conversation_id')->nullable()->index();
                $table->unsignedBigInteger('inbox_message_id')->nullable();

                // sha256 of the normalised id (angle brackets stripped, lowercased).
                $table->char('message_hash', 64);
                // Raw, truncated. Debugging only — never matched on.
                $table->string('message_id', 255)->nullable();
                // 'in' | 'out'. An outbound id is recorded so the customer's
                // reply can thread back to it.
                $table->string('direction', 8)->default('in');

                $table->timestamps();

                // The dedupe guarantee AND the threading lookup, in one index.
                $table->unique(['workspace_id', 'message_hash'], 'email_msgid_ws_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('email_message_ids');
        Schema::dropIfExists('email_accounts');
    }
};
