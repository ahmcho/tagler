<?php

namespace Tagler\Modules\Theme\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Theme\Models\Theme;

interface ThemeRepositoryContract extends EloquentRepositoryContract
{
    public function findBySlug(string $slug): ?Theme;

    /**
     * Every theme ordered by slug, with the type and name of each source but not its body.
     *
     * @return Collection<int, Theme>
     */
    public function allWithSourceNames(): Collection;

    /**
     * Makes this theme the only active one.
     */
    public function activate(Theme $theme): void;
}
