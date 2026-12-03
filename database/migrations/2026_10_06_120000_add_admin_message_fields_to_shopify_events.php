<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Shopify automation events: let the ADMIN notification be a DIFFERENT message
 * than the customer's, and go to SEVERAL admin numbers.
 *
 *   admin_numbers      — one-per-line / comma list of admin phone numbers
 *                        (supersedes the single admin_number; kept for back-compat)
 *   admin_template_id  — template for the admin message; NULL = same as customer
 *   admin_var_map      — the admin template's {{n}} → order-field mapping
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shopify_integration_events', function (Blueprint $table) {
            if (!Schema::hasColumn('shopify_integration_events', 'admin_numbers')) {
                $table->text('admin_numbers')->nullable()->after('admin_number');
            }
            if (!Schema::hasColumn('shopify_integration_events', 'admin_template_id')) {
                $table->unsignedBigInteger('admin_template_id')->nullable()->after('admin_numbers');
            }
            if (!Schema::hasColumn('shopify_integration_events', 'admin_var_map')) {
                $table->json('admin_var_map')->nullable()->after('admin_template_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('shopify_integration_events', function (Blueprint $table) {
            foreach (['admin_numbers', 'admin_template_id', 'admin_var_map'] as $col) {
                if (Schema::hasColumn('shopify_integration_events', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
