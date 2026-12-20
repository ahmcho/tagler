<?php

namespace Tagler\Modules\Pages\Models;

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
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Tagler\Modules\Auth\Concerns\HasActivityLogs;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Meta\Concerns\HasSeoMeta;
use Tagler\Modules\Meta\Contracts\SeoMetableContract;
use Tagler\Modules\Meta\Models\SeoMeta;
use Tagler\Modules\Pages\Database\Factories\PageFactory;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Pages\Enums\PageStatusEnum;
use Tagler\Modules\Pages\Observers\PageObserver;
use Tagler\Modules\Pages\Support\MarkdownRenderer;
use Tagler\Modules\Pages\Support\PagePath;
use Tagler\Modules\Pages\Support\PublicPageCache;
use Tagler\Modules\Settings\Concerns\HasLocalDates;
use Tagler\Modules\Settings\Support\LocalDateFormatter;
use Tagler\Modules\Translation\Concerns\HasTranslations;
use Tagler\Modules\Translation\Contracts\TranslatableContract;
use Tagler\Modules\Translation\Models\ModelTranslation;

/**
 * Locale-independent page data. Titles, slugs, paths and bodies live in model_translations, one row per locale and
 * field. A locale exists when it has a title and a slug.
 *
 * @property int $id
 * @property int|null $parent_id
 * @property PageStatusEnum $status
 * @property bool $is_homepage
 * @property string|null $layout
 * @property string|null $code The PHP code section, see PageCodeRunner
 * @property CarbonInterface|null $publish_date
 * @property string|null $publish_time Time of day as `HH:MM`
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, ModelTranslation> $translations
 * @property-read Collection<int, ActivityLog> $activities
 * @property-read int|null $activities_count
 * @property-read Collection<int, Page> $children
 * @property-read int|null $children_count
 * @property-read Page|null $parent
 * @property-read Collection<int, SeoMeta> $seoMeta
 * @property-read int|null $seo_meta_count
 * @property-read int|null $translations_count
 *
 * @method static \Tagler\Modules\Pages\Database\Factories\PageFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Page newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Page newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Page query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Page whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Page whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Page whereIsHomepage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Page whereLayout($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Page whereParentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Page wherePublishDate($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Page wherePublishTime($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Page whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Page whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
#[Table(name: 'pages')]
#[UseFactory(PageFactory::class)]
#[Fillable(['parent_id', 'status', 'layout', 'code', 'publish_date', 'publish_time'])]
#[ObservedBy([PageObserver::class])]
class Page extends Model implements SeoMetableContract, TranslatableContract
{
    /** @use HasFactory<PageFactory> */
    use HasActivityLogs, HasFactory, HasLocalDates, HasSeoMeta, HasTranslations;

    /**
     * The field names this model stores translations for.
     *
     * @var list<string>
     */
    protected static array $translatableFields = ['title', 'subtitle', 'slug', 'path', 'body', 'body_format'];

    /**
     * The fields that mark a locale as present.
     *
     * @var list<string>
     */
    protected static array $requiredLocaleFields = ['title', 'slug'];

    /**
     * The moment the page goes live, from its date and time. Null when the page
     * has no publish date, which means it is live as soon as its status allows.
     */
    public function publishAt(): ?CarbonInterface
    {
        if ($this->publish_date === null) {
            return null;
        }

        return Carbon::parse($this->publish_date->toDateString().' '.($this->publish_time ?? '00:00'), LocalDateFormatter::timezone());
    }

    /**
     * Whether visitors may see the page at the given moment. Pure check, no
     * query. The repository applies the same rule in SQL.
     */
    public function isLive(CarbonInterface $now): bool
    {
        if (! in_array($this->status, [PageStatusEnum::Published, PageStatusEnum::Scheduled], true)) {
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
     * The address a visitor uses in one locale, for example `/en/about`. The homepage has no path segment. Null when
     * the page does not exist in that locale.
     */
    public function publicUrl(string $locale): ?string
    {
        $path = $this->translationFor($locale)?->path;

        if ($path === null) {
            return null;
        }

        return $path === PagePath::HOMEPAGE ? "/{$locale}" : "/{$locale}/{$path}";
    }

    /**
     * The absolute public address, built from APP_URL. It does not depend on the request host, because the public
     * props are cached. The default-locale homepage is the root address `/`.
     */
    public function absoluteUrl(string $locale): ?string
    {
        $path = $this->translationFor($locale)?->path;

        if ($path === null) {
            return null;
        }

        $base = rtrim((string) config('app.url'), '/');

        if ($path === PagePath::HOMEPAGE) {
            return $locale === LocaleEnum::default() ? $base.'/' : $base.'/'.$locale;
        }

        return $base.'/'.$locale.'/'.$path;
    }

    public function seoContentTitle(string $locale): ?string
    {
        return $this->translationFor($locale)?->title;
    }

    /**
     * Pages have no excerpt, so the description comes from the body.
     */
    public function seoDescriptionSource(string $locale): ?string
    {
        return $this->renderedBody($locale);
    }

    /**
     * Pages have no featured image yet.
     */
    public function seoFeaturedImage(): ?Media
    {
        return null;
    }

    public function seoUrl(string $locale): ?string
    {
        return $this->absoluteUrl($locale);
    }

    public function seoOgType(): string
    {
        return 'website';
    }

    public function seoIsHomepage(): bool
    {
        return $this->is_homepage;
    }

    public function seoMetaChanged(): void
    {
        app(PublicPageCache::class)->forgetPage($this->id);
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * A translation also changes the hreflang links of the other locales, so every locale of the page is cleared.
     */
    protected function translationsChanged(): void
    {
        $this->seoMetaChanged();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => PageStatusEnum::class,
            'is_homepage' => 'boolean',
            'publish_date' => 'date',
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
