<?php

namespace Tagler\Modules\Blog\Concerns;

use Closure;
use Illuminate\Support\Facades\Log;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Enums\BlogImportStatusEnum;
use Tagler\Modules\Blog\Exceptions\BlogImportCancelledException;
use Tagler\Modules\Blog\Exceptions\BlogImportException;
use Tagler\Modules\Blog\Support\Import\BlogImportFiles;
use Tagler\Modules\Blog\Support\Import\BlogImportState;
use Throwable;

/**
 * The end of a run in the queue worker, for the services that have one. It handles every error, so a job never fails
 * with a trace that could hold connection data.
 *
 * @property-read BlogImportState $state
 * @property-read BlogImportFiles $files
 */
trait HasImportRun
{
    /**
     * @param  Closure(): (array<string, mixed>|null)  $work  returns the summary
     */
    protected function finishRun(string $runId, Closure $work): void
    {
        try {
            $this->state->finish($runId, BlogImportStatusEnum::Completed, $work());
        } catch (BlogImportCancelledException) {
            $this->state->finish($runId, BlogImportStatusEnum::Cancelled);
        } catch (BlogImportException $exception) {
            $this->state->finish($runId, BlogImportStatusEnum::Failed, error: $exception->error);
        } catch (Throwable $exception) {
            Log::channel('blog')->error('Blog import failed.', [
                'error' => $exception->getMessage(),
                'at' => $exception->getFile().':'.$exception->getLine(),
            ]);
            $this->state->finish($runId, BlogImportStatusEnum::Failed, error: BlogImportErrorEnum::Unexpected);
        } finally {
            $this->files->cleanUp($runId);
        }
    }
}
