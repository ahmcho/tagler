<?php

namespace Tagler\Modules\Media\Support\Nodes;

use Illuminate\Validation\ValidationException;
use Tagler\Modules\Media\Models\MediaFolder;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use Tagler\Modules\Media\Services\Contracts\MediaFolderServiceContract;
use Tagler\Modules\Media\Support\Zip\ZipSink;

/**
 * A folder and the nodes inside it. Moving a folder moves its contents with it, so `move()` does
 * not recurse. Trashing recurses, then deletes the folder only when nothing is left in it.
 */
final class MediaFolderNode implements MediaNode
{
    /**
     * @param  list<MediaNode>  $children
     */
    public function __construct(
        private readonly MediaFolder $folder,
        private readonly array $children,
        private readonly MediaFolderServiceContract $folders,
        private readonly MediaRepositoryContract $files,
    ) {}

    public function addToZip(ZipSink $zip, ?string $directory): void
    {
        $path = $zip->addDirectory($directory, $this->folder->name);

        foreach ($this->children as $child) {
            $child->addToZip($zip, $path);
        }
    }

    public function move(?int $folderId, MediaBatchReport $report): void
    {
        try {
            $this->folders->move($this->folder, $folderId);

            $report->done();
        } catch (ValidationException $exception) {
            $report->skip($this->type(), $this->id(), $this->name(), $this->firstMessage($exception));
        }
    }

    public function trash(MediaBatchReport $report): void
    {
        foreach ($this->children as $child) {
            $child->trash($report);
        }

        // Trashed files still point at this folder, which blocks the delete. They go to the root instead.
        $this->files->detachTrashedFromFolder($this->folder->getKey());

        try {
            $this->folders->delete($this->folder);

            $report->done();
        } catch (ValidationException) {
            $report->skip($this->type(), $this->id(), $this->name(), __('media.batch.folder_not_empty'));
        }
    }

    public function type(): string
    {
        return 'folder';
    }

    public function id(): string
    {
        return (string) $this->folder->getKey();
    }

    public function name(): string
    {
        return $this->folder->name;
    }

    private function firstMessage(ValidationException $exception): string
    {
        return (string) collect($exception->errors())->flatten()->first();
    }
}
