<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Locale-independent post data. Titles, slugs and bodies live in model_translations. A partial unique index there
 * keeps one post slug per locale.
 */
return new class extends Migration
{
    private const string SLUG_INDEX = 'model_translations_post_slug_unique';

    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->string('status', 20)->default('draft');
            $table->date('publish_date')->nullable();
            $table->time('publish_time')->nullable();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('series_id')->nullable()->constrained('series')->nullOnDelete();
            $table->unsignedInteger('series_position')->nullable();
            $table->unsignedBigInteger('view_count')->default(0);
            $table->timestamps();

            $table->index(['status', 'publish_date', 'publish_time']);
            $table->index(['series_id', 'series_position']);
            $table->index('author_id');
        });

        DB::statement('CREATE UNIQUE INDEX '.self::SLUG_INDEX." ON model_translations (locale, value) WHERE translatable_type = 'post' AND field = 'slug'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS '.self::SLUG_INDEX);
        DB::table('model_translations')->where('translatable_type', 'post')->delete();

        Schema::dropIfExists('posts');
    }
};
