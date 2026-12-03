<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Multi-image (carousel) support for LinkedIn posts. media_type gains 'carousel';
 * the image set is stored as json — media_urls (public URLs for display /
 * aggregator) + media_paths (storage-relative paths for the binary upload to the
 * Images API). Published via the newer /rest/posts content.multiImage flow.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('linkedin_scheduled_posts')) {
            return;
        }
        Schema::table('linkedin_scheduled_posts', function (Blueprint $table) {
            if (! Schema::hasColumn('linkedin_scheduled_posts', 'media_urls')) {
                $table->json('media_urls')->nullable();
            }
            if (! Schema::hasColumn('linkedin_scheduled_posts', 'media_paths')) {
                $table->json('media_paths')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('linkedin_scheduled_posts', function (Blueprint $table) {
            foreach (['media_urls', 'media_paths'] as $col) {
                if (Schema::hasColumn('linkedin_scheduled_posts', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
