<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SQLSTATE[22001] / MySQL 1406 on connecting a LINE channel.
 *
 * line_channel_id was created as string(32) under the comment "numeric LINE
 * channel id", but LineConnectController stores data.userId from
 * /v2/bot/info — the BOT's user id, which is 33 characters: a 'U' prefix
 * plus 32 hex (e.g. Uee4b000d04730cc197344a29921975b0). One character over,
 * so every connect attempt threw on save() before the webhook was ever
 * registered.
 *
 * Two neighbours had the same defect in the other direction — the controller
 * truncates to a length LARGER than the column, so the guard that was meant
 * to prevent 1406 could itself cause one:
 *
 *   display_name   column 128   guarded to 255
 *   picture_url    column 255   guarded to 1000
 *
 * Widened so the column is the larger side in every case. Sized for the
 * documented LINE shapes with headroom, not to the exact byte.
 */
return new class extends Migration
{
    /** column => [new length, nullable] */
    private const COLUMNS = [
        'line_channel_id' => 64,    // 33 today; room for prefixed/opaque ids
        'basic_id'        => 64,    // '@' + handle
        'display_name'    => 255,   // matches the controller's guard
        'picture_url'     => 1024,  // CDN urls with query strings run long
    ];

    public function up(): void
    {
        if (! Schema::hasTable('line_channels')) {
            return;
        }

        Schema::table('line_channels', function (Blueprint $table) {
            foreach (self::COLUMNS as $column => $length) {
                if (Schema::hasColumn('line_channels', $column)) {
                    $table->string($column, $length)->nullable()->change();
                }
            }
        });
    }

    public function down(): void
    {
        // Deliberately not narrowed back. Reversing would truncate real stored
        // ids — a 33-char userId cannot fit in 32 — and would reintroduce the
        // exact failure this migration exists to fix.
    }
};
