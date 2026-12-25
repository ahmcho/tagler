<?php

namespace Tagler\Modules\Blog\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Carbon;
use Tagler\Modules\Auth\Concerns\HasActivityLogs;
use Tagler\Modules\Auth\Enums\MediaCollectionEnum;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Blog\Database\Factories\PostFactory;
use Tagler\Modules\Blog\Enums\PostStatusEnum;
use Tagler\Modules\Blog\Enums\SocialNetworkEnum;
use Tagler\Modules\Blog\Observers\PostObserver;
use Tagler\Modules\Blog\Support\PublicPostCache;
use Tagler\Modules\Media\Concerns\HasMedia;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Meta\Concerns\HasSeoMeta;
use Tagler\Modules\Meta\Contracts\SeoMetableContract;
use Tagler\Modules\Meta\Models\SeoMeta;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;
use Tagler\Modules\Pages\Support\MarkdownRenderer;
use Tagler\Modules\Settings\Concerns\HasLocalDates;
use Tagler\Modules\Settings\Support\LocalDateFormatter;
use Tagler\Modules\Translation\Concerns\HasTranslations;
use Tagler\Modules\Translation\Contracts\TranslatableContract;
use Tagler\Modules\Translation\Models\ModelTranslation;

/**
 * Locale-independent post data. Titles, slugs, excerpts and bodies live in model_translations, one row per locale and
 * field. A locale exists when it has a title and a slug. The public address is `/{locale}/blog/{slug}`.
 *
 * @property int $id
 * @property PostStatusEnum $status
 * @property CarbonInterface|null $publish_date
 * @property string|null $publish_time Time of day as `HH:MM`
 * @property int|null $author_id
 * @property int|null $series_id
 * @property int|null $series_position
 * @property string|null $code The PHP code section, see PageCodeRunner
 * @property SocialNetworkEnum|null $social_network The network of the linked post
 * @property string|null $social_url The address of the linked post, as the editor typed it
 * @property int $view_count
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, ModelTranslation> $translations
 * @property-read Collection<int, Media> $cover
 * @property-read User|null $author
 * @property-read Series|null $series
 * @property-read Collection<int, Category> $categories
 * @property-read Collection<int, Tag> $tags
 * @property-read Collection<int, ActivityLog> $activities
 * @property-read int|null $activities_count
 * @property-read int|null $categories_count
 * @property-read int|null $cover_count
 * @property-read Collection<int, SeoMeta> $seoMeta
 * @property-read int|null $seo_meta_count
 * @property-read int|null $tags_count
 * @property-read int|null $translations_count
 *
 * @method static \Tagler\Modules\Blog\Database\Factories\PostFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Post newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Post newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Post query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Post whereAuthorId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Post whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Post whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Post wherePublishDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Post wherePublishTime($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Post whereSeriesId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Post whereSeriesPosition($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Post whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Post whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Post whereViewCount($value)
 *
 * @mixin \Eloquent
 */
#[Table(name: 'posts')]
#[UseFactory(PostFactory::class)]
#[Fillable(['status', 'publish_date', 'publish_time', 'author_id', 'series_id', 'series_position', 'code', 'social_network', 'social_url'])]
#[ObservedBy([PostObserver::class])]
class Post extends Model implements SeoMetableContract, TranslatableContract
{
    /** @use HasFactory<PostFactory> */
    use HasActivityLogs, HasFactory, HasLocalDates, HasMedia, HasSeoMeta, HasTranslations;

    /**
     * The field names this model stores translations for.
     *
     * @var list<string>
     */
    protected static array $translatableFields = ['title', 'subtitle', 'slug', 'excerpt', 'body', 'body_format'];

    /**
     * The fields that mark a locale as present.
     *
     * @var list<string>
     */
    protected static array $requiredLocaleFields = ['title', 'slug'];

    /**
     * The moment the post goes live, from its date and time. Null when the post has no publish date, which means it
     * is live as soon as its status allows.
     */
    public function publishAt(): ?CarbonInterface
    {
        if ($this->publish_date === null) {
            return null;
        }

        return Carbon::parse($this->publish_date->toDateString().' '.($this->publish_time ?? '00:00'), LocalDateFormatter::timezone());
    }

    /**
     * Whether visitors may see the post at the given moment. Pure check, no query. The repository applies the same
     * rule in SQL.
     */
    public function isLive(CarbonInterface $now): bool
    {
        if (! in_array($this->status, [PostStatusEnum::Published, PostStatusEnum::Scheduled], true)) {
            return false;
        }

        $publishAt = $this->publishAt();

        return $publishAt === null || $publishAt->lessThanOrEqualTo($now);
    }

    /**
     * The HTML a visitor sees in one locale. Markdown bodies are rendered here, so the stored text stays as written.
     * Needs the `translations` relation loaded.
     */
    public function renderedBody(string $locale): ?string
    {
        $translation = $this->translationFor($locale);

        if (! filled($translation?->body)) {
            return null;
        }

        return BodyFormatEnum::tryFrom((string) $translation->body_format) === BodyFormatEnum::Markdown
            ? app(MarkdownRenderer::class)->render($translation->body)
            : $translation->body;
    }

    /**
     * The address a visitor uses in one locale, for example `/en/blog/hello`. Null when the post does not exist in
     * that locale.
     */
    public function publicUrl(string $locale): ?string
    {
        $slug = $this->translationFor($locale)?->slug;

        return $slug === null ? null : '/'.$locale.'/'.config('modules.blog.path').'/'.$slug;
    }

    /**
     * The absolute public address, built from APP_URL, because the public props are cached.
     */
    public function absoluteUrl(string $locale): ?string
    {
        $path = $this->publicUrl($locale);

        return $path === null ? null : rtrim((string) config('app.url'), '/').$path;
    }

    public function coverImage(): ?Media
    {
        return $this->cover->first();
    }

    public function seoContentTitle(string $locale): ?string
    {
        return $this->translationFor($locale)?->title;
    }

    /**
     * The excerpt when the locale has one, else the body.
     */
    public function seoDescriptionSource(string $locale): ?string
    {
        $excerpt = $this->translationFor($locale)?->excerpt;

        return filled($excerpt) ? e($excerpt) : $this->renderedBody($locale);
    }

    public function seoFeaturedImage(): ?Media
    {
        return $this->coverImage();
    }

    public function seoUrl(string $locale): ?string
    {
        return $this->absoluteUrl($locale);
    }

    public function seoOgType(): string
    {
        return 'article';
    }

    public function seoIsHomepage(): bool
    {
        return false;
    }

    public function seoMetaChanged(): void
    {
        app(PublicPostCache::class)->forgetPost($this->id);
    }

    /**
     * The cover image. The collection holds at most one file.
     *
     * @return MorphToMany<Media, $this>
     */
    public function cover(): MorphToMany
    {
        return $this->media(MediaCollectionEnum::CoverCollection->value);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /**
     * @return BelongsTo<Series, $this>
     */
    public function series(): BelongsTo
    {
        return $this->belongsTo(Series::class);
    }

    /**
     * @return BelongsToMany<Category, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * A translation also changes the hreflang links and the series box of other parts.
     */
    protected function translationsChanged(): void
    {
        if ($this->series_id !== null) {
            app(PublicPostCache::class)->flushAll();

            return;
        }

        $this->seoMetaChanged();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PostStatusEnum::class,
            'publish_date' => 'date',
            'series_position' => 'integer',
            'social_network' => SocialNetworkEnum::class,
            'view_count' => 'integer',
        ];
    }

    /**
     * The time is stored as `HH:MM:SS`. The form and the snapshots use `HH:MM`.
     *
     * @return Attribute<string|null, string|null>
     */
    protected function publishTime(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): ?string => $value === null ? null : substr($value, 0, 5),
        );
    }
}
