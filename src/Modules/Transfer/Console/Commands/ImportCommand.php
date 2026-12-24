<?php

namespace Tagler\Modules\Transfer\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Tagler\Modules\Auth\Repositories\Contracts\UserRepositoryContract;
use Tagler\Modules\Transfer\Concerns\HasTransferProgress;
use Tagler\Modules\Transfer\Enums\TransferKindEnum;
use Tagler\Modules\Transfer\Exceptions\TransferException;
use Tagler\Modules\Transfer\Services\Contracts\TransferServiceContract;

#[Signature('tagler:import
                            {file : The zip file of tagler:export or of the Import/Export page}
                            {--user= : The email of the user who becomes the author of posts whose author has no account here}
                            {--force : Do not ask for a confirmation}')]
#[Description('Replace the settings, content, themes and files of the CMS with the ones of a zip')]
class ImportCommand extends Command
{
    use HasTransferProgress;

    public function handle(TransferServiceContract $service, UserRepositoryContract $users): int
    {
        /** @var User|null $user */
        $user = $this->option('user') ? $users->findByEmail($this->option('user')) : null;

        if ($user === null && $this->option('user')) {
            $this->components->error("No user has the email [{$this->option('user')}].");

            return Command::FAILURE;
        }

        try {
            $manifest = $service->inspect($this->argument('file'), $user);
        } catch (TransferException $exception) {
            $this->components->error($exception->error->message());
            $this->components->bulletList(["Reason: {$exception->getMessage()}"]);

            return Command::FAILURE;
        }

        $this->components->twoColumnDetail('Source', "{$manifest['app_name']} ({$manifest['source_url']})");
        $this->components->twoColumnDetail('Created', $manifest['created_at']);
        $this->components->twoColumnDetail('Pages, posts, media', "{$manifest['tables']['pages']}, {$manifest['tables']['posts']}, {$manifest['tables']['media']}");

        // Without a terminal the question answers itself with "no".
        if (! $this->option('force') && ! $this->components->confirm('The import deletes the current content of this CMS and replaces it. Continue?')) {
            $this->components->warn('Nothing changed.');

            return Command::FAILURE;
        }

        if ($this->transfer($service, TransferKindEnum::Import, $this->argument('file'), $user) === null) {
            return Command::FAILURE;
        }

        $this->components->info('The import is complete.');

        return Command::SUCCESS;
    }
}
