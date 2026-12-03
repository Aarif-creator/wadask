<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Product variants (size / colour / … on one product). Additive — the flat
 * wa_products row stays the source of truth for single-variant products; a
 * product with variants has one row PER option combination here. Per-variant
 * SKU, price, and stock live on this table so the storefront, cart, orders and
 * Meta catalog can target a specific variant (item_group_id groups them).
 *
 * A NULL price_minor means "inherit the parent product's price"; stock is always
 * tracked at the variant grain when variants exist.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wa_product_variants', function (Blueprint $table) {
            $table->id();
            // workspace_id carried for the same tenant-scoping + fast filtering
            // every other store table uses (avoids a join back to the product).
            $table->unsignedBigInteger('workspace_id')->index();
            $table->unsignedBigInteger('product_id')->index();

            // The option combination this variant represents, e.g.
            // {"Size":"M","Color":"Black"} — one source of truth for matching a
            // cart/order line to a variant. `variant_label` is the denormalised
            // display string ("Black / M") so lists don't rebuild it each render.
            $table->json('options_json')->nullable();
            $table->string('variant_label')->nullable();

            $table->string('sku')->nullable();
            // NULL price_minor → inherit the parent product's price.
            $table->integer('price_minor')->nullable();
            $table->integer('compare_price_minor')->nullable();

            $table->integer('stock_qty')->default(0);
            $table->integer('reserved_qty')->default(0);
            $table->boolean('in_stock')->default(true);

            $table->string('image_url')->nullable();
            $table->integer('weight_grams')->nullable();

            // Per-variant Meta catalog id + its own sync state (Meta treats each
            // variant as its own item grouped by the parent's item_group_id).
            $table->string('meta_retailer_id')->nullable()->index();
            $table->string('meta_sync_status')->nullable();

            $table->integer('sort_order')->default(0);

            $table->timestamps();
            $table->softDeletes();

            // A given SKU is unique within a workspace (when set). Null SKUs are
            // allowed to repeat (MySQL treats NULLs as distinct in a unique idx).
            $table->unique(['workspace_id', 'sku'], 'wa_product_variants_ws_sku_unique');
        });

        // FK to the parent product — deleting a product removes its variants.
        // Guarded so a non-standard engine/driver never blocks the migration.
        try {
            Schema::table('wa_product_variants', function (Blueprint $table) {
                $table->foreign('product_id')
                    ->references('id')->on('wa_products')
                    ->cascadeOnDelete();
            });
        } catch (\Throwable $e) {
            // FK optional — the app also deletes variants via the model/observer.
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wa_product_variants');
    }
};
