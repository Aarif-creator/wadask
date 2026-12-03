<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Welcome "re-greet returning customers" toggle.
 *
 * Default behaviour is unchanged: a Welcome fires once per contact and is never
 * re-sent. When this flag is ON, the Welcome re-fires after the rule's cooldown
 * window has elapsed since the last greet — so a customer who returns after
 * (e.g.) 24h or 3 days is greeted again. OFF (default) keeps today's behaviour.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('keyword_replies') || Schema::hasColumn('keyword_replies', 'welcome_resend')) {
            return;
        }
        Schema::table('keyword_replies', function (Blueprint $t) {
            $t->boolean('welcome_resend')->default(false)->after('cooldown');
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('keyword_replies') && Schema::hasColumn('keyword_replies', 'welcome_resend')) {
            Schema::table('keyword_replies', function (Blueprint $t) {
                $t->dropColumn('welcome_resend');
            });
        }
    }
};
