<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Marketing email opt-out for registered users. Set when a user clicks the
 * signed Unsubscribe link in a campaign email. Transactional mail (password
 * resets, verification, invites) ignores this flag — only admin email
 * campaigns must exclude opted-out users.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'email_opt_out_at')) {
                $table->timestamp('email_opt_out_at')->nullable()->after('welcome_email_sent_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'email_opt_out_at')) {
                $table->dropColumn('email_opt_out_at');
            }
        });
    }
};
