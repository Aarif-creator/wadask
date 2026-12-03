<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The MJML source of an email template. `html` stays the compiled, send-ready
 * output; `mjml` is what the visual builder (GrapesJS + grapesjs-mjml) edits and
 * re-opens, so a template can be changed without losing the layout.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email_templates') && ! Schema::hasColumn('email_templates', 'mjml')) {
            Schema::table('email_templates', function (Blueprint $table) {
                $table->longText('mjml')->nullable()->after('html');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('email_templates', 'mjml')) {
            Schema::table('email_templates', function (Blueprint $table) {
                $table->dropColumn('mjml');
            });
        }
    }
};
