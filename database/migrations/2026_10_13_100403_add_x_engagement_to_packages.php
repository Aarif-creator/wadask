<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** X engagement plan features — mention auto-reply + post insights. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('packages')) {
            return;
        }
        Schema::table('packages', function (Blueprint $table) {
            if (! Schema::hasColumn('packages', 'x_replies')) {
                $table->boolean('x_replies')->nullable();
            }
            if (! Schema::hasColumn('packages', 'x_insights')) {
                $table->boolean('x_insights')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            foreach (['x_replies', 'x_insights'] as $col) {
                if (Schema::hasColumn('packages', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
