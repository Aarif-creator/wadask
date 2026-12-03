<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Exactly-once log for automated "your plan expires soon" reminder emails.
 * One row per (workspace, reminder-threshold, the plan period that is ending),
 * so a given reminder for a given billing period is never sent twice even if
 * the sweep runs many times a day.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plan_expiry_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id')->constrained('workspaces')->cascadeOnDelete();
            // The threshold in days this row covers (e.g. 7, 3, 1).
            $table->unsignedSmallInteger('days');
            // The plan_ends_at DATE this reminder was for — so a renewal (new
            // period, new date) gets its own fresh reminders.
            $table->date('period_ends_on');
            $table->string('email', 191)->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'days', 'period_ends_on'], 'plan_expiry_once');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_expiry_reminders');
    }
};
