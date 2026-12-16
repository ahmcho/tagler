<?php

namespace App\Modules\Theme\Console\Commands;

use App\Modules\Theme\Contracts\ThemeRegistryContract;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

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
