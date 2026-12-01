<?php

namespace App\Modules\Theme\Console\Commands;

use App\Modules\Theme\Contracts\ThemeRegistryContract;
use App\Modules\Theme\Contracts\ThemeServiceContract;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tagler:theme:list')]
#[Description('List the installed themes and mark the active one')]
class ThemeListCommand extends Command
{
    public function handle(ThemeRegistryContract $registry, ThemeServiceContract $themes): int
    {
        $active = $themes->activeTheme()?->slug;

        $rows = array_map(fn ($theme): array => [
            $theme->slug,
            $theme->name,
            $theme->version,
            implode(', ', array_keys($theme->templates)),
            $theme->slug === $active ? 'yes' : 'no',
        ], array_values($registry->all()));

        $this->table(['Slug', 'Name', 'Version', 'Templates', 'Active'], $rows);

        return Command::SUCCESS;
    }
}
