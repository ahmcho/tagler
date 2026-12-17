<?php

namespace Tagler\Modules\Theme\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Models\ThemeSource;

interface ThemeSourceRepositoryContract extends EloquentRepositoryContract
{
    /**
     * The source with this key. Pass a null locale for every type but content.
     */
    public function findSource(int $themeId, ThemeSourceTypeEnum $type, string $name, ?string $locale): ?ThemeSource;

    /**
     * The source with this key in the theme with this slug. Pass a null locale for every type but content.
     */
    public function findSourceForThemeSlug(string $slug, ThemeSourceTypeEnum $type, string $name, ?string $locale): ?ThemeSource;

    /**
     * The other sources of a theme whose body contains the text. A cheap pre-filter for the delete guard.
     *
     * @return Collection<int, ThemeSource>
     */
    public function containing(int $themeId, string $text, int $exceptId): Collection;

    /**
     * Whether another row with the same type and name exists, which for content means another locale.
     */
    public function hasOtherLocale(ThemeSource $source): bool;

    /**
     * Every row of one source name, such as each locale of a content block.
     *
     * @return Collection<int, ThemeSource>
     */
    public function forName(int $themeId, ThemeSourceTypeEnum $type, string $name): Collection;

    /**
     * Every source of the theme with this slug, with its body. The public renderer reads them in one query.
     *
     * @return Collection<int, ThemeSource>
     */
    public function forThemeSlug(string $slug): Collection;
}
