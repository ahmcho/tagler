<?php

namespace Tagler\Modules\Meta\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Tagler\Modules\Meta\Models\SeoMeta;

/**
 * Gives an owner model its search and social meta, one row per locale. The rows are deleted with the owner,
 * because a morph relation has no foreign key.
 *
 * @mixin Model
 */
trait HasSeoMeta
{
    public static function bootHasSeoMeta(): void
    {
        static::deleting(function (Model $owner): void {
            /** @var Model&self $owner */
            $owner->seoMeta()->delete();
        });
    }

    /**
     * @return MorphMany<SeoMeta, $this>
     */
    public function seoMeta(): MorphMany
    {
        return $this->morphMany(SeoMeta::class, 'metable');
    }

    /**
     * The stored meta of one locale, or null when every value is automatic. Loads the relation once.
     */
    public function seoMetaFor(string $locale): ?SeoMeta
    {
        return $this->seoMeta->firstWhere('locale', $locale);
    }
}
