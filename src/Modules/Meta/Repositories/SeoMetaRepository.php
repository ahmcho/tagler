<?php

namespace Tagler\Modules\Meta\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Meta\Models\SeoMeta;
use Tagler\Modules\Meta\Repositories\Contracts\SeoMetaRepositoryContract;

class SeoMetaRepository extends EloquentRepository implements SeoMetaRepositoryContract
{
    public function __construct(SeoMeta $model)
    {
        parent::__construct($model);
    }

    public function saveFor(Model $owner, string $locale, array $attributes): ?SeoMeta
    {
        if (! $this->hasCustomValue($attributes)) {
            $this->deleteFor($owner, $locale);

            return null;
        }

        return $this->model->newQuery()->updateOrCreate(
            ['metable_type' => $owner->getMorphClass(), 'metable_id' => $owner->getKey(), 'locale' => $locale],
            $attributes,
        );
    }

    /**
     * Deletes through the model, so the observer clears the owner's cache.
     */
    public function deleteFor(Model $owner, string $locale): void
    {
        $this->model->newQuery()
            ->where('metable_type', $owner->getMorphClass())
            ->where('metable_id', $owner->getKey())
            ->where('locale', $locale)
            ->first()
            ?->delete();
    }

    public function usingMedia(int $mediaId): Collection
    {
        return $this->model->newQuery()
            ->where(fn ($query) => $query->where('og_image_id', $mediaId)->orWhere('twitter_image_id', $mediaId))
            ->with('metable')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function hasCustomValue(array $attributes): bool
    {
        foreach ($attributes as $value) {
            if ($value !== null && $value !== false && $value !== '') {
                return true;
            }
        }

        return false;
    }
}
