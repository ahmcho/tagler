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
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Blog\Database\Factories\TagFactory;
use Tagler\Modules\Blog\Support\PublicPostCache;
use Tagler\Modules\Translation\Concerns\HasTranslations;
use Tagler\Modules\Translation\Models\ModelTranslation;

/**
 * A keyword on a post. Its name and slug per locale live in model_translations. A locale exists when it has both.
 *
 * The public address is `/{locale}/blog/tag/{slug}`.
 *
 * @property int $id
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, ModelTranslation> $translations
 * @property-read Collection<int, Post> $posts
 * @property-read Collection<int, ActivityLog> $activities
 * @property-read int|null $activities_count
 * @property-read int|null $posts_count
 * @property-read int|null $translations_count
 *
 * @method static \Tagler\Modules\Blog\Database\Factories\TagFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tag newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tag newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tag query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tag whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tag whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tag whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
#[Table(name: 'tags')]
#[UseFactory(TagFactory::class)]
class Tag extends Model
{
    /** @use HasFactory<TagFactory> */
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
     * The address a visitor uses in one locale. Null when the tag does not exist in that locale.
     */
    public function publicUrl(string $locale): ?string
    {
        $slug = $this->translationFor($locale)?->slug;

        return $slug === null ? null : '/'.$locale.'/'.config('modules.blog.path').'/tag/'.$slug;
    }

    /**
     * @return BelongsToMany<Post, $this>
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class);
    }

    /**
     * The name shows on every post that has the tag.
     */
    protected function translationsChanged(): void
    {
        app(PublicPostCache::class)->flushAll();
    }
}
