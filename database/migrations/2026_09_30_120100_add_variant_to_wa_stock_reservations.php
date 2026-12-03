<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Let a stock hold target a specific product VARIANT (size/colour), not just the
 * product. Nullable — a hold on a single-variant product leaves variant_id null
 * and keeps decrementing the product row exactly as before.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('wa_stock_reservations', 'variant_id')) {
            Schema::table('wa_stock_reservations', function (Blueprint $table) {
                $table->unsignedBigInteger('variant_id')->nullable()->after('product_id')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('wa_stock_reservations', 'variant_id')) {
            Schema::table('wa_stock_reservations', function (Blueprint $table) {
                $table->dropColumn('variant_id');
            });
        }
    }
};
