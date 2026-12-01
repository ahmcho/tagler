<?php

namespace App\Modules\Theme\Console\Commands;

use App\Modules\Theme\Contracts\ThemeRegistryContract;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tagler:theme:clear-cache')]
#[Description('Clear the theme scan cache. Run it after a theme folder or its theme.json changes')]
class ThemeClearCacheCommand extends Command
{
    public function handle(ThemeRegistryContract $registry): int
    {
        $registry->forget();

        $this->components->info('The theme cache is cleared. The next request scans the theme folders again.');

        return Command::SUCCESS;
    }
}
