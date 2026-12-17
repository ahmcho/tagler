<?php

namespace Tagler\Modules\Theme\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;

#[Signature('tagler:theme:activate {slug : The slug of the installed theme}')]
#[Description('Make an installed theme the active theme of the public site')]
class ThemeActivateCommand extends Command
{
    public function handle(ThemeServiceContract $themes): int
    {
        try {
            $theme = $themes->activate((string) $this->argument('slug'));
        } catch (ValidationException $exception) {
            $this->components->error((string) collect($exception->errors())->flatten()->first());

            return Command::FAILURE;
        }

        $this->components->info("The theme \"{$theme->name}\" is now active.");

        return Command::SUCCESS;
    }
}
