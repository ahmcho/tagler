<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Moves the page SEO title and description from page_translations into seo_meta. The column lengths are the same,
 * so no value is cut. `down()` restores the columns and copies the values back.
 */
return new class extends Migration
{
    private const string MORPH_TYPE = 'page';

    public function up(): void
    {
        $now = now();

        DB::table('page_translations')
            ->where(fn ($query) => $query->whereNotNull('seo_title')->orWhereNotNull('seo_description'))
            ->orderBy('id')
            ->each(function (object $translation) use ($now): void {
                DB::table('seo_meta')->insert([
                    'metable_type' => self::MORPH_TYPE,
                    'metable_id' => $translation->page_id,
                    'locale' => $translation->locale,
                    'seo_title' => $translation->seo_title,
                    'seo_description' => $translation->seo_description,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });

        Schema::table('page_translations', function (Blueprint $table): void {
            $table->dropColumn(['seo_title', 'seo_description']);
        });
    }

    public function down(): void
    {
        Schema::table('page_translations', function (Blueprint $table): void {
            $table->after('path', function (Blueprint $table): void {
                $table->string('seo_title', 255)->nullable();
                $table->string('seo_description', 500)->nullable();
            });
        });

        DB::table('seo_meta')
            ->where('metable_type', self::MORPH_TYPE)
            ->orderBy('id')
            ->each(function (object $meta): void {
                DB::table('page_translations')
                    ->where('page_id', $meta->metable_id)
                    ->where('locale', $meta->locale)
                    ->update(['seo_title' => $meta->seo_title, 'seo_description' => $meta->seo_description]);
            });

        DB::table('seo_meta')->where('metable_type', self::MORPH_TYPE)->delete();
    }
};
