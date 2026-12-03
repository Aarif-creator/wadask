<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Register Brazilian Portuguese (pt-BR) as an official built-in locale.
 *
 * Idempotent upsert keyed on `code`, mirroring 2026_05_26_180000_seed_languages:
 *   - NEW installs run this migration and get pt-BR in the selector.
 *   - EXISTING installs get it on upgrade (this is the "upgrade migration" the
 *     contributor asked for), without touching their other language rows.
 *
 * The translation strings live in `lang/pt-BR.json` (shipped alongside this
 * migration), matching Laravel's JSON locale convention and the `lang/<code>.json`
 * filenames the rest of the pack uses.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        DB::table('languages')->updateOrInsert(
            ['code' => 'pt-BR'],
            [
                'name'        => 'Portuguese (Brazil)',
                'native_name' => 'Português (Brasil)',
                'direction'   => 'ltr',
                'is_active'   => true,
                // After generic Portuguese (pt = 5) in the selector.
                'sort_order'  => 6,
                'updated_at'  => $now,
                'created_at'  => DB::raw('COALESCE(created_at, NOW())'),
            ]
        );
    }

    public function down(): void
    {
        // Only remove the row we added; never touch a locale an operator curated.
        DB::table('languages')->where('code', 'pt-BR')->delete();
    }
};
