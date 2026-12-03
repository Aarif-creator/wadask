<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Allow a variant's stock to be NULL = untracked / unlimited (matches
 * wa_products.stock_qty semantics). Needed for imported store variations that
 * don't manage stock at the variation level but are still sellable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wa_product_variants', function (Blueprint $table) {
            $table->integer('stock_qty')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('wa_product_variants', function (Blueprint $table) {
            $table->integer('stock_qty')->default(0)->change();
        });
    }
};
