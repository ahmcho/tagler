<?php

namespace Tagler\Modules\Theme\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Exceptions\InvalidThemeException;
use Tagler\Modules\Theme\Support\ThemePackageReader;

#[Signature('tagler:theme:install {slug : The folder name of a bundled theme package}')]
#[Description('Install or update a bundled theme package in the database. Changed sources keep a revision')]
class ThemeInstallCommand extends Command
{
    public function handle(ThemePackageReader $reader, ThemeServiceContract $themes): int
    {
        $slug = (string) $this->argument('slug');
        $folder = config('modules.theme.path').'/'.$slug;

        if (preg_match('/^[a-z][a-z0-9-]{1,39}$/', $slug) !== 1 || ! is_dir($folder)) {
            $this->components->error("No theme package \"{$slug}\" in ".config('modules.theme.path').'.');

            return Command::FAILURE;
        }

        try {
            $theme = $themes->install($reader->read($folder));
        } catch (InvalidThemeException $exception) {
            $this->components->error($exception->getMessage());

            return Command::FAILURE;
        }

        $this->components->info("The theme \"{$theme->name}\" {$theme->version} is installed.");

        return Command::SUCCESS;
    }
}
