<?php

namespace Tagler\Modules\Theme\Repositories;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Theme\Models\Theme;
use Tagler\Modules\Theme\Repositories\Contracts\ThemeRepositoryContract;

class ThemeRepository extends EloquentRepository implements ThemeRepositoryContract
{
    public function __construct(Theme $model)
    {
        parent::__construct($model);
    }

    public function findBySlug(string $slug): ?Theme
    {
        return $this->model->newQuery()->where('slug', $slug)->first();
    }

    /**
     * @return Collection<int, Theme>
     */
    public function allWithSourceNames(): Collection
    {
        return $this->model->newQuery()
            ->with(['sources' => fn (HasMany $query): HasMany => $query->select(['id', 'theme_id', 'type', 'name'])->orderBy('id')])
            ->orderBy('slug')
            ->get();
    }

    /**
     * Clears the old active row first, so the partial unique index never sees two active rows.
     */
    public function activate(Theme $theme): void
    {
        $this->model->newQuery()->where('is_active', true)->whereKeyNot($theme->id)->update(['is_active' => false]);
        $this->model->newQuery()->whereKey($theme->id)->update(['is_active' => true]);

        $theme->is_active = true;
    }
}
