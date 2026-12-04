<?php

namespace App\Modules\Meta\Repositories\Contracts;

use App\Modules\Meta\Models\SeoMeta;
use Crud\Repositories\Contracts\EloquentRepositoryContract;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface SeoMetaRepositoryContract extends EloquentRepositoryContract
{
    /**
     * Writes the meta of one owner and locale. When every value is automatic the row is removed, so null is returned.
     *
     * @param  array<string, mixed>  $attributes  Column values, images as media ids
     */
    public function saveFor(Model $owner, string $locale, array $attributes): ?SeoMeta;

    public function deleteFor(Model $owner, string $locale): void;

    /**
     * The meta rows that use this media as the Open Graph or X image, with their owner loaded.
     *
     * @return Collection<int, SeoMeta>
     */
    public function usingMedia(int $mediaId): Collection;
}
