<?php

namespace Tagler\Modules\Blog\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Kalnoy\Nestedset\NodeTrait as HasNodes;
use Tagler\Modules\Auth\Concerns\HasActivityLogs;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Blog\Concerns\HasPublicPostTranslations;
use Tagler\Modules\Blog\Database\Factories\CategoryFactory;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Translation\Contracts\TranslatableContract;
use Tagler\Modules\Translation\Models\ModelTranslation;

/**
 * A topic a post belongs to. Its name and slug per locale live in model_translations. A locale exists when it has
 * both. The public address is `/{locale}/blog/category/{slug}`.
 *
 * Categories form a nested set. Set `parent_id` through the model, never with a mass update, so that `_lft` and `_rgt`
 * follow.
 *
 * @property int $id
 * @property int|null $parent_id
 * @property int $_lft
 * @property int $_rgt
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, ModelTranslation> $translations
 * @property-read Collection<int, Post> $posts
 * @property-read Category|null $parent
 * @property-read Collection<int, Category> $children
 * @property-read Collection<int, Category> $ancestors
 * @property-read Collection<int, ActivityLog> $activities
 * @property-read int|null $activities_count
 * @property-read int|null $posts_count
 * @property-read int|null $translations_count
 *
 * @method static \Tagler\Modules\Blog\Database\Factories\CategoryFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Category whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
#[Table(name: 'categories')]
#[UseFactory(CategoryFactory::class)]
#[Fillable(['parent_id'])]
class Category extends Model implements TranslatableContract
{
    /** @use HasFactory<CategoryFactory> */
    use HasActivityLogs, HasFactory, HasNodes, HasPublicPostTranslations;

    /**
     * The field names this model stores translations for.
     *
     * @var list<string>
     */
    protected static array $translatableFields = ['name', 'slug'];

    /**
     * The fields that mark a locale as present.
     *
     * @var list<string>
     */
    protected static array $requiredLocaleFields = ['name', 'slug'];

    /**
     * The address a visitor uses in one locale. Null when the category does not exist in that locale.
     */
    public function publicUrl(string $locale): ?string
    {
        $slug = $this->translationFor($locale)?->slug;

        return $slug === null ? null : '/'.$locale.'/'.config('modules.blog.path').'/category/'.$slug;
    }

    /**
     * The names from the root to this category in the default locale, for example `News → Sport`. Needs the
     * `translations` and `ancestors.translations` relations loaded.
     */
    public function pathName(): string
    {
        return $this->ancestors
            ->sortBy('_lft')
            ->push($this)
            ->map(fn (Category $category): string => $category->translationFor(LocaleEnum::default())->name ?? '#'.$category->id)
            ->implode(' → ');
    }

    /**
     * @return BelongsToMany<Post, $this>
     */
    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class);
    }
}
