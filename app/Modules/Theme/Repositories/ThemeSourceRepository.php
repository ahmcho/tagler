<?php

namespace App\Modules\Theme\Repositories;

use App\Modules\Theme\Enums\ThemeSourceTypeEnum;
use App\Modules\Theme\Models\ThemeSource;
use App\Modules\Theme\Repositories\Contracts\ThemeSourceRepositoryContract;
use Crud\Repositories\EloquentRepository;
use Illuminate\Database\Eloquent\Collection;

class ThemeSourceRepository extends EloquentRepository implements ThemeSourceRepositoryContract
{
    public function __construct(ThemeSource $model)
    {
        parent::__construct($model);
    }

    public function findSource(int $themeId, ThemeSourceTypeEnum $type, string $name, ?string $locale): ?ThemeSource
    {
        return $this->model->newQuery()
            ->where('theme_id', $themeId)
            ->where('type', $type)
            ->where('name', $name)
            ->where('locale', $locale)
            ->first();
    }

    public function findSourceForThemeSlug(string $slug, ThemeSourceTypeEnum $type, string $name, ?string $locale): ?ThemeSource
    {
        return $this->model->newQuery()
            ->whereRelation('theme', 'slug', $slug)
            ->where('type', $type)
            ->where('name', $name)
            ->where('locale', $locale)
            ->orderBy('id')
            ->first();
    }

    /**
     * @return Collection<int, ThemeSource>
     */
    public function containing(int $themeId, string $text, int $exceptId): Collection
    {
        return $this->model->newQuery()
            ->where('theme_id', $themeId)
            ->whereKeyNot($exceptId)
            ->whereLike('body', '%'.addcslashes($text, '\\%_').'%')
            ->orderBy('type')
            ->orderBy('name')
            ->orderBy('locale')
            ->get();
    }

    /**
     * @return Collection<int, ThemeSource>
     */
    public function forName(int $themeId, ThemeSourceTypeEnum $type, string $name): Collection
    {
        return $this->model->newQuery()
            ->where('theme_id', $themeId)
            ->where('type', $type)
            ->where('name', $name)
            ->orderBy('locale')
            ->get();
    }

    public function hasOtherLocale(ThemeSource $source): bool
    {
        return $this->model->newQuery()
            ->where('theme_id', $source->theme_id)
            ->where('type', $source->type)
            ->where('name', $source->name)
            ->whereKeyNot($source->id)
            ->exists();
    }

    /**
     * @return Collection<int, ThemeSource>
     */
    public function forThemeSlug(string $slug): Collection
    {
        return $this->model->newQuery()
            ->whereRelation('theme', 'slug', $slug)
            ->get(['id', 'type', 'name', 'locale', 'body']);
    }
}
