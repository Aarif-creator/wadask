<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reusable email templates for the native email channel — built in the visual
 * drag-and-drop builder (GrapesJS) and picked as a campaign's content.
 *
 * `html` is the rendered, inline-styled email body ready to send; `design_json`
 * is the builder's own project data, kept so a template can be re-opened and
 * edited later without losing the layout.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email_templates')) {
            return;
        }

        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('workspace_id')->index();
            $table->unsignedBigInteger('created_by')->nullable();

            $table->string('name', 191);
            $table->string('subject', 255)->nullable();

            // The rendered, send-ready HTML (styles inlined by the builder).
            $table->longText('html')->nullable();
            // GrapesJS project data, so the template re-opens in the editor intact.
            $table->longText('design_json')->nullable();

            $table->string('status', 24)->default('ready');

            $table->timestamps();

            $table->index(['workspace_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};
