<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TikTok Shop product import: dedupe key so a re-import upserts the same
 * wa_products row instead of duplicating, mirroring shopify_product_id /
 * woo_product_id. Nullable + indexed on (workspace_id, tiktok_product_id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wa_products', function (Blueprint $table) {
            if (! Schema::hasColumn('wa_products', 'tiktok_product_id')) {
                $table->string('tiktok_product_id', 64)->nullable()->after('woo_product_id');
                $table->index(['workspace_id', 'tiktok_product_id'], 'wa_products_tiktok_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('wa_products', function (Blueprint $table) {
            if (Schema::hasColumn('wa_products', 'tiktok_product_id')) {
                $table->dropIndex('wa_products_tiktok_idx');
                $table->dropColumn('tiktok_product_id');
            }
        });
    }
};
