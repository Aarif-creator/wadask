<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('voice_numbers')) {
            Schema::create('voice_numbers', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('name', 120);
                $table->string('provider', 40)->default('telnyx');
                $table->string('sip_domain', 191);
                $table->string('username', 191);
                $table->text('password');
                $table->string('caller_id_number', 64);
                $table->string('caller_id_name', 120)->nullable();
                $table->json('inbound_dids')->nullable();
                $table->string('inbound_handler', 40)->default('none');
                $table->unsignedBigInteger('inbound_assistant_id')->nullable();
                $table->unsignedBigInteger('inbound_flow_id')->nullable();
                $table->string('outbound_proxy', 191)->nullable();
                $table->unsignedInteger('port')->default(5061);
                $table->string('transport', 16)->default('WSS');
                $table->unsignedInteger('max_concurrent_calls')->default(5);
                $table->unsignedInteger('monthly_minutes_cap')->nullable();
                $table->json('codecs')->nullable();
                $table->string('registration_status', 32)->default('pending');
                $table->string('last_error', 255)->nullable();
                $table->timestamp('last_checked_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('voice_calls')) {
            Schema::create('voice_calls', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->unsignedBigInteger('voice_number_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->unsignedBigInteger('contact_id')->nullable();
                $table->unsignedBigInteger('deal_id')->nullable();
                $table->string('direction', 16)->default('outbound');
                $table->string('from_number', 64);
                $table->string('to_number', 64);
                $table->string('status', 32)->default('initiated');
                $table->string('monitor_mode', 24)->nullable();
                $table->unsignedInteger('duration_seconds')->default(0);
                $table->string('recording_path', 255)->nullable();
                $table->longText('transcript')->nullable();
                $table->text('ai_summary')->nullable();
                $table->string('external_call_id', 191)->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('ended_at')->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('voice_calls');
        Schema::dropIfExists('voice_numbers');
    }
};
