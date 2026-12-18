<?php

namespace Tagler\Modules\Meta\Contracts;

use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Meta\Models\SeoMeta;

/**
 * A model that owns search and social meta, for example a page or a post. The resolver reads the content through
 * these methods, so the Meta module never needs to know the owner's module.
 */
interface SeoMetableContract
{
    /**
     * The content title in this locale. The automatic SEO title.
     */
    public function seoContentTitle(string $locale): ?string;

    /**
     * The excerpt, else the HTML body, in this locale. The automatic description is its plain text.
     */
    public function seoDescriptionSource(string $locale): ?string;

    /**
     * The featured image of the content. The first automatic Open Graph image.
     */
    public function seoFeaturedImage(): ?Media;

    /**
     * The absolute public address of the content in this locale. The automatic canonical URL.
     */
    public function seoUrl(string $locale): ?string;

    /**
     * The `og:type`, for example `website` or `article`.
     */
    public function seoOgType(): string;

    /**
     * The homepage title gets no site name suffix.
     */
    public function seoIsHomepage(): bool;

    /**
     * Called when the owner's meta, or a media row it uses, changes. The owner clears its own cache here.
     */
    public function seoMetaChanged(): void;

    /**
     * The stored meta of one locale, or null when every value is automatic. `HasSeoMeta` provides it.
     */
    public function seoMetaFor(string $locale): ?SeoMeta;
}
