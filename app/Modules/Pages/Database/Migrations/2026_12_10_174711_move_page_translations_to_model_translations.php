<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Moves page titles, slugs, paths and bodies from page_translations into model_translations, one row per non-blank
 * field, and replaces the `(locale, path)` unique key with a partial unique index on the page path rows. `down()`
 * recreates page_translations with its previous schema and copies the rows back.
 */
return new class extends Migration
{
    private const string MORPH_TYPE = 'page';

    private const string PATH_INDEX = 'model_translations_page_path_unique';

    public function up(): void
    {
        if (DB::table('model_translations')->where('translatable_type', self::MORPH_TYPE)->exists()) {
            throw new RuntimeException('model_translations already holds page rows. Remove them before this migration runs.');
        }

        DB::statement(<<<'SQL'
            INSERT INTO model_translations (translatable_type, translatable_id, locale, field, value, created_at, updated_at)
            SELECT 'page', t.page_id, t.locale, f.field, f.value, t.created_at, t.updated_at
            FROM page_translations t
            CROSS JOIN LATERAL (VALUES
                ('title', t.title), ('subtitle', t.subtitle), ('slug', t.slug),
                ('path', t.path), ('body', t.body), ('body_format', t.body_format)
            ) AS f(field, value)
            WHERE f.value IS NOT NULL AND f.value <> ''
            ORDER BY t.id
        SQL);

        DB::statement('CREATE UNIQUE INDEX '.self::PATH_INDEX." ON model_translations (locale, value) WHERE translatable_type = 'page' AND field = 'path'");

        Schema::drop('page_translations');
    }

    public function down(): void
    {
        Schema::create('page_translations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('title', 255);
            $table->string('subtitle', 255)->nullable();
            $table->string('slug', 255);
            $table->string('path', 1024);
            $table->timestamps();
            $table->text('body')->nullable();
            $table->string('body_format', 16)->default('html');

            $table->unique(['page_id', 'locale']);
            $table->unique(['locale', 'path']);
        });

        DB::statement(<<<'SQL'
            INSERT INTO page_translations (page_id, locale, title, subtitle, slug, path, body, body_format, created_at, updated_at)
            SELECT * FROM (
                SELECT translatable_id, locale,
                    MAX(value) FILTER (WHERE field = 'title') AS title,
                    MAX(value) FILTER (WHERE field = 'subtitle') AS subtitle,
                    MAX(value) FILTER (WHERE field = 'slug') AS slug,
                    MAX(value) FILTER (WHERE field = 'path') AS path,
                    MAX(value) FILTER (WHERE field = 'body') AS body,
                    COALESCE(MAX(value) FILTER (WHERE field = 'body_format'), 'html') AS body_format,
                    MIN(created_at) AS created_at,
                    MAX(updated_at) AS updated_at
                FROM model_translations
                WHERE translatable_type = 'page'
                GROUP BY translatable_id, locale
            ) AS pivoted
            WHERE title IS NOT NULL AND slug IS NOT NULL AND path IS NOT NULL
            ORDER BY translatable_id, locale
        SQL);

        DB::statement('DROP INDEX IF EXISTS '.self::PATH_INDEX);
        DB::table('model_translations')->where('translatable_type', self::MORPH_TYPE)->delete();
    }
};
