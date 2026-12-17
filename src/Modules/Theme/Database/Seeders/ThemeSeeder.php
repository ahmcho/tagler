<?php

namespace Tagler\Modules\Theme\Database\Seeders;

use Illuminate\Database\Seeder;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Support\ThemePackageReader;

class ThemeSeeder extends Seeder
{
    private const string DEFAULT_THEME = 'default';

    /**
     * Installs the bundled default theme when it has no sources yet, and activates it when no theme is active.
     * The container runs this on each start, so it never overwrites an installed theme: edits made in the CMS stay.
     * Run `tagler:theme:install default` to update the theme from its package.
     */
    public function run(ThemePackageReader $reader, ThemeRegistryContract $registry, ThemeServiceContract $themes): void
    {
        if (($registry->find(self::DEFAULT_THEME)?->sources ?? []) === []) {
            $themes->install($reader->read(config('modules.theme.path').'/'.self::DEFAULT_THEME));
        }

        if ($themes->activeTheme() === null) {
            $themes->activate(self::DEFAULT_THEME);
        }
    }
}
