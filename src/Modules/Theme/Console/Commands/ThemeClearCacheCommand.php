<?php

namespace Tagler\Modules\Theme\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;

#[Signature('tagler:theme:clear-cache')]
#[Description('Clear the cached theme list. Run it after a theme row is changed outside the CMS')]
class ThemeClearCacheCommand extends Command
{
    public function handle(ThemeRegistryContract $registry): int
    {
        $registry->forget();

        $this->components->info('The theme cache is cleared. The next request reads the themes from the database.');

        return Command::SUCCESS;
    }
}
