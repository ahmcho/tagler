<?php

namespace App\Console\Commands;

use App\Contracts\SetupServiceContract;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tagler:setup:token')]
#[Description('Show the token that the setup screen of a new installation asks for')]
class ShowSetupTokenCommand extends Command
{
    public function handle(SetupServiceContract $setup): int
    {
        if ($setup->isCompleted()) {
            $this->components->info('The setup is complete. It needs no token.');

            return Command::SUCCESS;
        }

        $this->components->info('Setup token: '.$setup->token());

        return Command::SUCCESS;
    }
}
