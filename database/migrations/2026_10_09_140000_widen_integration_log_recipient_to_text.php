<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * `recipient` was VARCHAR(64) on the commerce integration logs. When an event
 * fans out to a customer + several admin numbers, the joined recipient string
 * exceeds 64 chars and the log write throws
 * ("SQLSTATE[22001] Data too long for column 'recipient'"), which crashed the
 * whole webhook dispatch (messages still sent, but the log failed → 500 →
 * Shopify retry). Widen to TEXT so any number of recipients fits.
 */
return new class extends Migration
{
    private array $tables = ['shopify_integration_logs', 'woocommerce_integration_logs'];

    public function up(): void
    {
        foreach ($this->tables as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'recipient')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->text('recipient')->nullable()->change();
                });
            }
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $t) {
            if (Schema::hasTable($t) && Schema::hasColumn($t, 'recipient')) {
                Schema::table($t, function (Blueprint $table) {
                    $table->string('recipient', 64)->nullable()->change();
                });
            }
        }
    }
};
