<?php

namespace App\Modules\Pages\Models;

use App\Modules\Auth\Concerns\HasActivityLogs;
use App\Modules\Pages\Database\Factories\PageTranslationFactory;
use App\Modules\Pages\Enums\BodyFormatEnum;
use App\Modules\Pages\Enums\LocaleEnum;
use App\Modules\Pages\Observers\PageTranslationObserver;
use App\Modules\Pages\Support\MarkdownRenderer;
use App\Modules\Pages\Support\PagePath;
use App\Modules\Settings\Concerns\HasLocalDates;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The per-locale part of a page: title, slug and the path built from it, and the
 * HTML body. Search and social meta live in the Meta module. Each locale has its own slugs and paths.
 *
 * @property int $id
 * @property int $page_id
 * @property string $locale
 * @property string $title
 * @property string|null $subtitle
 * @property string $slug
 * @property string $path
 * @property string|null $body The body as written: sanitised HTML, or Markdown
 * @property BodyFormatEnum $body_format
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 */
#[Table(name: 'page_translations')]
#[UseFactory(PageTranslationFactory::class)]
#[Fillable(['page_id', 'locale', 'title', 'subtitle', 'slug', 'path', 'body', 'body_format'])]
#[ObservedBy([PageTranslationObserver::class])]
class PageTranslation extends Model
{
    /** @use HasFactory<PageTranslationFactory> */
    use HasActivityLogs, HasFactory, HasLocalDates;

    /**
     * The HTML a visitor sees. Markdown bodies are rendered here, so the stored text stays as written.
     */
    public function renderedBody(): ?string
    {
        if ($this->body === null || $this->body === '') {
            return null;
        }

        return $this->body_format === BodyFormatEnum::Markdown
            ? app(MarkdownRenderer::class)->render($this->body)
            : $this->body;
    }

    /**
     * The address a visitor uses for this translation, for example `/en/about`. The homepage has no path segment.
     */
    public function publicUrl(): string
    {
        return $this->path === PagePath::HOMEPAGE ? "/{$this->locale}" : "/{$this->locale}/{$this->path}";
    }

    /**
     * The absolute public address, built from APP_URL. It does not depend on the request host, because the public
     * props are cached. The default-locale homepage is the root address `/`.
     */
    public function absoluteUrl(): string
    {
        $base = rtrim((string) config('app.url'), '/');

        if ($this->path === PagePath::HOMEPAGE) {
            return $this->locale === LocaleEnum::default() ? $base.'/' : $base.'/'.$this->locale;
        }

        return $base.'/'.$this->locale.'/'.$this->path;
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    protected function casts(): array
    {
        return [
            'body_format' => BodyFormatEnum::class,
        ];
    }
}
