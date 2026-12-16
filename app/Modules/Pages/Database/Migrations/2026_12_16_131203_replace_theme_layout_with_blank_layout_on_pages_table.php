<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The theme_layout toggle goes away: a page that had it off now uses the theme's `blank` layout. Rolling back turns
 * the toggle off again for every `blank` page and clears its layout.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('pages')->where('theme_layout', false)->update(['layout' => 'blank']);

        Schema::table('pages', function (Blueprint $table): void {
            $table->dropColumn('theme_layout');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->boolean('theme_layout')->default(true)->after('layout');
        });

        DB::table('pages')->where('layout', 'blank')->update(['theme_layout' => false, 'layout' => null]);
    }
};
