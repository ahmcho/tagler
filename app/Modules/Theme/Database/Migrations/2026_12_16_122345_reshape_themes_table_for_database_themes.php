<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Themes now live in the database. The row keeps the setting definitions and marks the active theme, which the
 * `active_theme` setting did before. A partial unique index allows only one active theme.
 */
return new class extends Migration
{
    private const string ACTIVE_SETTING = 'active_theme';

    public function up(): void
    {
        Schema::table('themes', function (Blueprint $table): void {
            $table->renameColumn('settings', 'settings_values');
        });

        Schema::table('themes', function (Blueprint $table): void {
            $table->after('author', function (Blueprint $table): void {
                $table->jsonb('settings_schema')->nullable();
                $table->boolean('is_active')->default(false);
            });
        });

        DB::statement('CREATE UNIQUE INDEX themes_one_active_unique ON themes (is_active) WHERE is_active');

        $activeSlug = DB::table('settings')->where('key', self::ACTIVE_SETTING)->value('value');

        if (is_string($activeSlug) && $activeSlug !== '') {
            DB::table('themes')->where('slug', $activeSlug)->update(['is_active' => true]);
        }

        DB::table('settings')->where('key', self::ACTIVE_SETTING)->delete();
    }

    public function down(): void
    {
        $activeSlug = DB::table('themes')->where('is_active', true)->value('slug');

        if (is_string($activeSlug)) {
            DB::table('settings')->insert([
                'key' => self::ACTIVE_SETTING,
                'value' => $activeSlug,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::statement('DROP INDEX IF EXISTS themes_one_active_unique');

        Schema::table('themes', function (Blueprint $table): void {
            $table->dropColumn(['settings_schema', 'is_active']);
            $table->renameColumn('settings_values', 'settings');
        });
    }
};
