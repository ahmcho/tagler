<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Categories and tags hold only an id. Their name and slug per locale live in model_translations, where a partial
 * unique index keeps one slug per locale for each type. The pivots link them to posts.
 */
return new class extends Migration
{
    /** @var array<string, string> morph alias => slug index name */
    private const array SLUG_INDEXES = [
        'category' => 'model_translations_category_slug_unique',
        'tag' => 'model_translations_tag_slug_unique',
    ];

    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table): void {
            $table->id();
            $table->timestamps();
        });

        Schema::create('category_post', function (Blueprint $table): void {
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();

            $table->primary(['category_id', 'post_id']);
            $table->index('post_id');
        });

        Schema::create('post_tag', function (Blueprint $table): void {
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();

            $table->primary(['post_id', 'tag_id']);
            $table->index('tag_id');
        });

        foreach (self::SLUG_INDEXES as $type => $index) {
            DB::statement("CREATE UNIQUE INDEX {$index} ON model_translations (locale, value) WHERE translatable_type = '{$type}' AND field = 'slug'");
        }
    }

    public function down(): void
    {
        foreach (self::SLUG_INDEXES as $type => $index) {
            DB::statement('DROP INDEX IF EXISTS '.$index);
            DB::table('model_translations')->where('translatable_type', $type)->delete();
        }

        Schema::dropIfExists('post_tag');
        Schema::dropIfExists('category_post');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('categories');
    }
};
