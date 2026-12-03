<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Carry the chosen product VARIANT on an order line (size/colour), plus a
 * denormalised label for display. Nullable — single-variant order lines leave
 * both null and render exactly as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wa_order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('wa_order_items', 'variant_id')) {
                $table->unsignedBigInteger('variant_id')->nullable()->after('product_id')->index();
            }
            if (!Schema::hasColumn('wa_order_items', 'variant_label')) {
                $table->string('variant_label')->nullable()->after('name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('wa_order_items', function (Blueprint $table) {
            foreach (['variant_id', 'variant_label'] as $col) {
                if (Schema::hasColumn('wa_order_items', $col)) $table->dropColumn($col);
            }
        });
    }
};
