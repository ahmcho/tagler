<?php

namespace App\Modules\Theme\Repositories\Contracts;

use App\Modules\Theme\Models\Theme;
use Crud\Repositories\Contracts\EloquentRepositoryContract;
use Illuminate\Database\Eloquent\Collection;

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
