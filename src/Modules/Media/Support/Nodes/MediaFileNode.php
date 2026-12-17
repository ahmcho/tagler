<?php

namespace Tagler\Modules\Media\Support\Nodes;

use Illuminate\Support\Facades\Storage;
use Tagler\Modules\Media\Exceptions\MediaInUseException;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Services\Contracts\MediaServiceContract;
use Tagler\Modules\Media\Support\Zip\ZipSink;

/**
 * A single stored file. It is the leaf of the node tree.
 */
final class MediaFileNode implements MediaNode
{
    public function __construct(
        private readonly Media $file,
        private readonly MediaServiceContract $files,
    ) {}

    public function addToZip(ZipSink $zip, ?string $directory): void
    {
        if (! Storage::disk($this->file->disk)->exists($this->file->path)) {
            return;
        }

        $zip->addFile($directory, $this->file->original_name, Storage::disk($this->file->disk)->readStream($this->file->path));
    }

    public function move(?int $folderId, MediaBatchReport $report): void
    {
        $this->files->move($this->file, $folderId);

        $report->done();
    }

    public function trash(MediaBatchReport $report): void
    {
        try {
            $this->files->trash($this->file, force: false);

            $report->done();
        } catch (MediaInUseException $exception) {
            $report->skip($this->type(), $this->id(), $this->name(), $exception->getMessage());
        }
    }

    public function type(): string
    {
        return 'file';
    }

    public function id(): string
    {
        return $this->file->uuid;
    }

    public function name(): string
    {
        return $this->file->original_name;
    }
}
