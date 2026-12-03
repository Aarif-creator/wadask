<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TikTok Shop SKU import: dedupe key so each TikTok SKU maps to one
 * wa_product_variants row idempotently (a re-import updates in place),
 * mirroring shopify_variant_id / woo_variation_id. Nullable + indexed.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wa_product_variants', function (Blueprint $table) {
            if (! Schema::hasColumn('wa_product_variants', 'tiktok_sku_id')) {
                $table->string('tiktok_sku_id')->nullable()->after('woo_variation_id')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('wa_product_variants', function (Blueprint $table) {
            if (Schema::hasColumn('wa_product_variants', 'tiktok_sku_id')) {
                $table->dropColumn('tiktok_sku_id');
            }
        });
    }
};
