<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Source ids so Shopify/Woo variant imports upsert idempotently (re-running an
 * import updates the same variant row instead of duplicating), mirroring
 * wa_products.shopify_product_id / woo_product_id.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wa_product_variants', function (Blueprint $table) {
            if (!Schema::hasColumn('wa_product_variants', 'shopify_variant_id')) {
                $table->string('shopify_variant_id')->nullable()->after('product_id')->index();
            }
            if (!Schema::hasColumn('wa_product_variants', 'woo_variation_id')) {
                $table->string('woo_variation_id')->nullable()->after('shopify_variant_id')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('wa_product_variants', function (Blueprint $table) {
            foreach (['shopify_variant_id', 'woo_variation_id'] as $col) {
                if (Schema::hasColumn('wa_product_variants', $col)) $table->dropColumn($col);
            }
        });
    }
};
