<?php

namespace Tests\Support;

use Illuminate\Database\Connection;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;

/**
 * Small SQLite databases of old sites, in the folder that `modules.blog.import.sqlite_path` names. The columns are
 * the ones of the real CMS and plugin migrations that the import reads.
 */
class OldBlogFixtures
{
    /**
     * An OctoberCMS database without records.
     */
    public static function october(string $file = 'october.sqlite'): Connection
    {
        $db = self::connect($file, '');
        $schema = $db->getSchemaBuilder();

        $schema->create('rainlab_blog_posts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('title')->nullable();
            $table->string('slug');
            $table->text('excerpt')->nullable();
            $table->text('content')->nullable();
            $table->text('content_html')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();
        });
        $schema->create('rainlab_blog_categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->integer('nest_left')->nullable();
        });
        $schema->create('rainlab_blog_posts_categories', function (Blueprint $table): void {
            $table->unsignedBigInteger('post_id');
            $table->unsignedBigInteger('category_id');
        });
        $schema->create('backend_users', function (Blueprint $table): void {
            $table->id();
            $table->string('email');
        });
        $schema->create('system_files', function (Blueprint $table): void {
            $table->id();
            $table->string('disk_name');
            $table->string('field')->nullable();
            $table->string('attachment_id')->nullable();
            $table->string('attachment_type')->nullable();
            $table->integer('sort_order')->nullable();
        });

        return $db;
    }

    /**
     * Adds RainLab.Translate with English as the default language.
     */
    public static function rainLabTranslate(Connection $db): void
    {
        $db->getSchemaBuilder()->create('rainlab_translate_locales', function (Blueprint $table): void {
            $table->id();
            $table->string('code');
            $table->boolean('is_default')->default(false);
        });
        $db->getSchemaBuilder()->create('rainlab_translate_attributes', function (Blueprint $table): void {
            $table->id();
            $table->string('locale');
            $table->string('model_id');
            $table->string('model_type');
            $table->text('attribute_data');
        });
        $db->table('rainlab_translate_locales')->insert([
            ['code' => 'de', 'is_default' => false],
            ['code' => 'en', 'is_default' => true],
            ['code' => 'ru', 'is_default' => false],
        ]);
    }

    /**
     * Adds the translation tables of the OctoberCMS core, which replace the ones of RainLab.Translate in newer versions.
     */
    public static function octoberCoreTranslations(Connection $db): void
    {
        $db->getSchemaBuilder()->create('system_site_definitions', function (Blueprint $table): void {
            $table->id();
            $table->string('locale')->nullable();
            $table->boolean('is_primary')->default(false);
        });
        $db->getSchemaBuilder()->create('system_translate_attributes', function (Blueprint $table): void {
            $table->id();
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->string('locale');
            $table->string('attribute');
            $table->text('value')->nullable();
        });
        $db->table('system_site_definitions')->insert([
            ['locale' => 'ru', 'is_primary' => false],
            ['locale' => 'en', 'is_primary' => true],
        ]);
    }

    /**
     * A WordPress database without posts, for a site whose own address is `https://old.example`.
     */
    public static function wordPress(string $file = 'wordpress.sqlite'): Connection
    {
        $db = self::connect($file, 'wp_');
        $schema = $db->getSchemaBuilder();

        $schema->create('posts', function (Blueprint $table): void {
            $table->id('ID');
            $table->unsignedBigInteger('post_author')->default(0);
            $table->string('post_date_gmt')->default('2024-05-01 10:00:00');
            $table->text('post_title')->default('');
            $table->string('post_name')->default('');
            $table->text('post_content')->default('');
            $table->text('post_excerpt')->default('');
            $table->string('post_status')->default('publish');
            $table->string('post_password')->default('');
            $table->string('post_type')->default('post');
        });
        $schema->create('terms', function (Blueprint $table): void {
            $table->id('term_id');
            $table->string('name');
            $table->string('slug');
        });
        $schema->create('term_taxonomy', function (Blueprint $table): void {
            $table->id('term_taxonomy_id');
            $table->unsignedBigInteger('term_id');
            $table->string('taxonomy');
            $table->text('description')->default('');
            $table->unsignedBigInteger('parent')->default(0);
        });
        $schema->create('term_relationships', function (Blueprint $table): void {
            $table->unsignedBigInteger('object_id');
            $table->unsignedBigInteger('term_taxonomy_id');
        });
        $schema->create('postmeta', function (Blueprint $table): void {
            $table->id('meta_id');
            $table->unsignedBigInteger('post_id');
            $table->string('meta_key');
            $table->text('meta_value');
        });
        $schema->create('options', function (Blueprint $table): void {
            $table->id('option_id');
            $table->string('option_name');
            $table->text('option_value');
        });
        $schema->create('users', function (Blueprint $table): void {
            $table->id('ID');
            $table->string('user_email');
        });

        self::option($db, 'home', 'https://old.example');
        self::option($db, 'siteurl', 'https://old.example');

        return $db;
    }

    public static function option(Connection $db, string $name, mixed $value): void
    {
        $db->table('options')->insert(['option_name' => $name, 'option_value' => is_array($value) ? serialize($value) : $value]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function post(Connection $db, array $attributes): int
    {
        return $db->table('posts')->insertGetId($attributes, 'ID');
    }

    /**
     * Adds a term with a taxonomy id that differs from its term id, and gives it to the records.
     *
     * @param  list<int>  $objects
     * @return int the term id
     */
    public static function term(Connection $db, string $taxonomy, string $name, string $slug, array $objects = [], int $parent = 0, string $description = ''): int
    {
        $termId = $db->table('terms')->insertGetId(['name' => $name, 'slug' => $slug], 'term_id');
        $taxonomyId = $termId + 1000;
        $db->table('term_taxonomy')->insert(['term_taxonomy_id' => $taxonomyId, 'term_id' => $termId, 'taxonomy' => $taxonomy, 'parent' => $parent, 'description' => $description]);

        foreach ($objects as $object) {
            $db->table('term_relationships')->insert(['object_id' => $object, 'term_taxonomy_id' => $taxonomyId]);
        }

        return $termId;
    }

    private static function connect(string $file, string $prefix): Connection
    {
        $path = config('modules.blog.import.sqlite_path').'/'.$file;
        touch($path);

        /** @var Connection $connection */
        $connection = DB::build(['name' => 'old-blog-'.$file, 'driver' => 'sqlite', 'database' => $path, 'prefix' => $prefix]);

        return $connection;
    }
}
