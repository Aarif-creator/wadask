<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Courier / shipment tracking for store orders (build point 2.7).
 *
 * Until now "shipped" was status-only — no carrier, no tracking number, no way
 * to give the buyer a live link. These four nullable columns hold the shipment
 * for a single-parcel order:
 *
 *   carrier          → the courier slug/name the operator picked (e.g. fedex, delhivery)
 *   tracking_number  → the carrier's AWB / tracking number
 *   tracking_url     → the buyer-facing deep link (driver-computed or raw)
 *   shipped_at       → when the order was marked shipped (stamped once)
 *
 * TRADE-OFF: single fields cover ONE parcel per order, which is the norm for
 * WhatsApp storefront orders. If multi-parcel / split shipments are needed
 * later, promote to a `wa_shipments` (order_id → many rows) table; these
 * columns then become the "primary parcel" convenience denormalisation and can
 * stay. Nullable throughout, so shipping without tracking still works exactly
 * as before — fully backward-compatible.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wa_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('wa_orders', 'carrier')) {
                $table->string('carrier', 64)->nullable()->after('status');
            }
            if (!Schema::hasColumn('wa_orders', 'tracking_number')) {
                // Indexed: the inbound courier webhook maps a tracking number
                // back to its order with a WHERE tracking_number = ? lookup.
                $table->string('tracking_number', 128)->nullable()->after('carrier')->index();
            }
            if (!Schema::hasColumn('wa_orders', 'tracking_url')) {
                $table->string('tracking_url', 1024)->nullable()->after('tracking_number');
            }
            if (!Schema::hasColumn('wa_orders', 'shipped_at')) {
                $table->timestamp('shipped_at')->nullable()->after('tracking_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('wa_orders', function (Blueprint $table) {
            foreach (['carrier', 'tracking_number', 'tracking_url', 'shipped_at'] as $col) {
                if (Schema::hasColumn('wa_orders', $col)) {
                    // Drop the index first where present, then the column.
                    if ($col === 'tracking_number') {
                        try { $table->dropIndex(['tracking_number']); } catch (\Throwable $e) {}
                    }
                    $table->dropColumn($col);
                }
            }
        });
    }
};
