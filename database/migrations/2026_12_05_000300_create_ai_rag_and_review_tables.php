<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('ai_knowledge_chunks')) {
            Schema::create('ai_knowledge_chunks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->unsignedBigInteger('assistant_id')->nullable()->index();
                $table->unsignedBigInteger('source_id')->nullable()->index();
                $table->string('kind', 32)->default('text'); // text | qa | url | sitemap | file | image | override
                $table->unsignedInteger('chunk_index')->default(0);
                $table->unsignedSmallInteger('priority')->default(1);
                $table->longText('content');
                $table->string('image_path', 255)->nullable();
                $table->string('image_caption', 500)->nullable();
                $table->unsignedInteger('tokens_estimate')->default(0);
                $table->json('embedding_json')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('ai_review_queue')) {
            Schema::create('ai_review_queue', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('workspace_id')->index();
                $table->unsignedBigInteger('assistant_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('source', 24)->default('playground'); // playground | live
                $table->text('question');
                $table->longText('original_answer');
                $table->longText('corrected_answer')->nullable();
                $table->string('status', 24)->default('pending'); // pending | resolved | dismissed
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_review_queue');
        Schema::dropIfExists('ai_knowledge_chunks');
    }
};
