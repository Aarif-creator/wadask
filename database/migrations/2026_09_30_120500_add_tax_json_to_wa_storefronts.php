<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Per-merchant store tax config (rate %, label, inclusive/exclusive). Mirrors
 * shipping_json — a storefront-owned setting, distinct from the platform's
 * global SaaS-billing tax (SystemSetting checkout.tax_rate).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wa_storefronts', function (Blueprint $table) {
            if (!Schema::hasColumn('wa_storefronts', 'tax_json')) {
                $table->json('tax_json')->nullable()->after('shipping_json');
            }
        });
    }

    public function down(): void
    {
        Schema::table('wa_storefronts', function (Blueprint $table) {
            if (Schema::hasColumn('wa_storefronts', 'tax_json')) $table->dropColumn('tax_json');
        });
    }
};
