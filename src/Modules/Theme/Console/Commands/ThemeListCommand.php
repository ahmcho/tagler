<?php

namespace Tagler\Modules\Theme\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Tagler\Modules\Theme\Contracts\ThemeRegistryContract;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;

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
            count($theme->sources),
            $theme->slug === $active ? 'yes' : 'no',
        ], array_values($registry->all()));

        $this->table(['Slug', 'Name', 'Version', 'Sources', 'Active'], $rows);

        return Command::SUCCESS;
    }
}
