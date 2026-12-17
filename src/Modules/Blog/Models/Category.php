<?php

namespace Tagler\Modules\Blog\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Tagler\Modules\Auth\Concerns\HasActivityLogs;
use Tagler\Modules\Blog\Database\Factories\CategoryFactory;
use Tagler\Modules\Blog\Support\PublicPostCache;
use Tagler\Modules\Translation\Concerns\HasTranslations;
use Tagler\Modules\Translation\Models\ModelTranslation;

/**
 * A topic a post belongs to. Its name and slug per locale live in model_translations. A locale exists when it has
 * both. The public address is `/{locale}/blog/category/{slug}`.
 *
 * @property int $id
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, ModelTranslation> $translations
 * @property-read Collection<int, Post> $posts
 */
#[Table(name: 'categories')]
#[UseFactory(CategoryFactory::class)]
class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasActivityLogs, HasFactory, HasTranslations;

    /**
     * @return array<int, string>
     */
    public static function translatableFields(): array
    {
        return ['name', 'slug'];
    }

    /**
     * @return array<int, string>
     */
    public static function requiredLocaleFields(): array
    {
        return ['name', 'slug'];
    }

    /**
     * The address a visitor uses in one locale. Null when the category does not exist in that locale.
     */
    public function publicUrl(string $locale): ?string
    {
        $slug = $this->translationFor($locale)?->slug;

        return $slug === null ? null : '/'.$locale.'/'.config('modules.blog.path').'/category/'.$slug;
    }

    /**
     * @return BelongsToMany<Post, $this>
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class);
    }

    /**
     * The name shows on every post that has the category.
     */
    protected function translationsChanged(): void
    {
        app(PublicPostCache::class)->flushAll();
    }
}
