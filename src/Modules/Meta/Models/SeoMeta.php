<?php

namespace Tagler\Modules\Meta\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Tagler\Modules\Auth\Concerns\HasActivityLogs;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Meta\Database\Factories\SeoMetaFactory;
use Tagler\Modules\Meta\Enums\TwitterCardEnum;
use Tagler\Modules\Meta\Observers\SeoMetaObserver;

/**
 * Search and social meta of one owner in one locale. A NULL value means "use the automatic value", which
 * `SeoMetaResolver` computes when the page renders.
 *
 * @property int $id
 * @property string $metable_type
 * @property int $metable_id
 * @property string $locale
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string|null $og_title
 * @property string|null $og_description
 * @property int|null $og_image_id
 * @property string|null $og_image_alt
 * @property int|null $twitter_image_id
 * @property string|null $twitter_title
 * @property string|null $twitter_description
 * @property TwitterCardEnum|null $twitter_card
 * @property string|null $keywords
 * @property string|null $canonical_url
 * @property bool $noindex
 * @property bool $nofollow
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Media|null $ogImage
 * @property-read Media|null $twitterImage
 * @property-read Collection<int, ActivityLog> $activities
 * @property-read int|null $activities_count
 * @property-read Model $metable
 *
 * @method static \Tagler\Modules\Meta\Database\Factories\SeoMetaFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereCanonicalUrl($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereKeywords($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereLocale($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereMetableId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereMetableType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereNofollow($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereNoindex($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereOgDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereOgImageAlt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereOgImageId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereOgTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereSeoDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereSeoTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereTwitterCard($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereTwitterDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereTwitterImageId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereTwitterTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|SeoMeta whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
#[Table(name: 'seo_meta')]
#[UseFactory(SeoMetaFactory::class)]
#[Fillable(['metable_type', 'metable_id', 'locale', 'seo_title', 'seo_description', 'og_title', 'og_description', 'og_image_id', 'og_image_alt', 'twitter_image_id', 'twitter_title', 'twitter_description', 'twitter_card', 'keywords', 'canonical_url', 'noindex', 'nofollow'])]
#[ObservedBy([SeoMetaObserver::class])]
class SeoMeta extends Model
{
    /** @use HasFactory<SeoMetaFactory> */
    use HasActivityLogs, HasFactory;

    /**
     * @return MorphTo<Model, $this>
     */
    public function metable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Includes trashed media. The resolver treats a trashed image as no image.
     *
     * @return BelongsTo<Media, $this>
     */
    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_id')->withTrashed();
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function twitterImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'twitter_image_id')->withTrashed();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'twitter_card' => TwitterCardEnum::class,
            'noindex' => 'boolean',
            'nofollow' => 'boolean',
        ];
    }
}
