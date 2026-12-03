<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** LinkedIn comment auto-reply plan feature. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('packages')) {
            return;
        }
        Schema::table('packages', function (Blueprint $table) {
            if (! Schema::hasColumn('packages', 'linkedin_replies')) {
                $table->boolean('linkedin_replies')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('packages', function (Blueprint $table) {
            if (Schema::hasColumn('packages', 'linkedin_replies')) {
                $table->dropColumn('linkedin_replies');
            }
        });
    }
};
