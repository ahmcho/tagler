<?php

namespace Tagler\Modules\Blog\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tagler\Modules\Auth\Concerns\HasActivityLogs;
use Tagler\Modules\Blog\Database\Factories\SeriesFactory;
use Tagler\Modules\Blog\Support\PublicPostCache;
use Tagler\Modules\Translation\Concerns\HasTranslations;
use Tagler\Modules\Translation\Models\ModelTranslation;

/**
 * An ordered group of posts. Its title per locale lives in model_translations. A series has no public page.
 *
 * @property int $id
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, ModelTranslation> $translations
 * @property-read Collection<int, Post> $posts
 */
#[Table(name: 'series')]
#[UseFactory(SeriesFactory::class)]
class Series extends Model
{
    /** @use HasFactory<SeriesFactory> */
    use HasActivityLogs, HasFactory, HasTranslations;

    /**
     * @return array<int, string>
     */
    public static function translatableFields(): array
    {
        return ['title'];
    }

    /**
     * @return array<int, string>
     */
    public static function requiredLocaleFields(): array
    {
        return ['title'];
    }

    /**
     * The parts in reading order.
     *
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class)->orderBy('series_position')->orderBy('id');
    }

    /**
     * The series title shows in the series box of every part.
     */
    protected function translationsChanged(): void
    {
        app(PublicPostCache::class)->flushAll();
    }
}
