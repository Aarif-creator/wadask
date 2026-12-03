<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-contact DISPLAY NAME override.
 *
 * Until now the WhatsApp profile name won everywhere and the saved contact name
 * was only a fallback for when Meta sent no profile name at all
 * (WaWebhookController: `if ($senderName === '')`). So a customer whose WhatsApp
 * name is "Raju 🔥" showed as that in the inbox even when the operator had them
 * saved properly.
 *
 * `display_name` flips that: when it is filled it wins everywhere; when empty
 * the WhatsApp profile name is used exactly as before. Kept SEPARATE from
 * `name` so the real/legal name and the label shown to agents can differ.
 *
 * TEXT (not string) because the column is encrypted at rest like `name` —
 * ciphertext is far longer than the plaintext it holds.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('contacts') || Schema::hasColumn('contacts', 'display_name')) {
            return;
        }

        Schema::table('contacts', function (Blueprint $table) {
            $table->text('display_name')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('contacts') || ! Schema::hasColumn('contacts', 'display_name')) {
            return;
        }

        Schema::table('contacts', function (Blueprint $table) {
            $table->dropColumn('display_name');
        });
    }
};
