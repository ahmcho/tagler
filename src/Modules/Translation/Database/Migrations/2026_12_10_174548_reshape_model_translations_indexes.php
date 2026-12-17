<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Widens `locale` to match `seo_meta`. The unique key already covers lookups by owner and by owner and locale, so the
 * two plain indexes go. A partial lookup index serves the path and slug resolvers and title sort and search. It
 * covers short fields only, because btree cannot index long body text.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('model_translations', function (Blueprint $table): void {
            $table->string('locale', 8)->change();
            $table->dropIndex('model_translations_locale_index');
            $table->dropIndex('model_translations_translatable_type_translatable_id_index');
        });

        DB::statement("CREATE INDEX model_translations_lookup_index ON model_translations (translatable_type, field, locale, value) WHERE field IN ('title', 'slug', 'path')");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS model_translations_lookup_index');

        Schema::table('model_translations', function (Blueprint $table): void {
            $table->string('locale', 3)->change();
            $table->index(['translatable_type', 'translatable_id'], 'model_translations_translatable_type_translatable_id_index');
            $table->index(['translatable_type', 'translatable_id', 'locale'], 'model_translations_locale_index');
        });
    }
};
