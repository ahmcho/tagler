<?php

namespace App\Modules\Theme\Database\Seeders;

use App\Modules\Theme\Contracts\ThemeServiceContract;
use App\Modules\Theme\Support\ThemePackageReader;
use Illuminate\Database\Seeder;

class ThemeSeeder extends Seeder
{
    private const string DEFAULT_THEME = 'default';

    /**
     * Installs the bundled default theme and activates it when no theme is active. Running it again updates the
     * theme and keeps a revision of each changed source.
     */
    public function run(ThemePackageReader $reader, ThemeServiceContract $themes): void
    {
        $themes->install($reader->read(config('modules.theme.path').'/'.self::DEFAULT_THEME));

        if ($themes->activeTheme() === null) {
            $themes->activate(self::DEFAULT_THEME);
        }
    }
}
