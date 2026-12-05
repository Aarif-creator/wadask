<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('wa_voice_campaigns')) {
            Schema::create('wa_voice_campaigns', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('name', 160);
                $table->string('caller_type', 16)->default('waba');
                $table->unsignedBigInteger('caller_id_ref')->nullable();
                $table->string('caller_label', 120)->nullable();
                $table->string('strategy', 24)->default('ai_agent');
                $table->unsignedBigInteger('assistant_id')->nullable();
                $table->string('audio_path', 255)->nullable();
                $table->text('greeting_text')->nullable();
                $table->string('amd_policy', 32)->default('hangup');
                $table->string('window_start', 8)->default('09:00');
                $table->string('window_end', 8)->default('18:00');
                $table->string('timezone', 64)->default('UTC');
                $table->unsignedInteger('concurrency_limit')->default(3);
                $table->boolean('allow_outside_24h')->default(false);
                $table->string('status', 24)->default('draft');
                $table->unsignedInteger('total_targets')->default(0);
                $table->unsignedInteger('called_count')->default(0);
                $table->unsignedInteger('callable_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->unsignedInteger('estimated_cost_minor')->default(0);
                $table->unsignedInteger('actual_cost_minor')->default(0);
                $table->json('meta')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('wa_voice_campaign_recipients')) {
            Schema::create('wa_voice_campaign_recipients', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('campaign_id')->index();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->unsignedBigInteger('contact_id')->nullable();
                $table->string('name', 160)->nullable();
                $table->string('phone', 64);
                $table->string('permission_status', 24)->default('requested');
                $table->string('call_status', 24)->default('pending');
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->unsignedInteger('cost_minor')->default(0);
                $table->string('last_error', 255)->nullable();
                $table->timestamp('called_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_voice_campaign_recipients');
        Schema::dropIfExists('wa_voice_campaigns');
    }
};
