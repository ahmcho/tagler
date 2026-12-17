<?php

namespace Tagler\Modules\Media\Support\Nodes;

use Tagler\Modules\Media\Support\Zip\ZipSink;

/**
 * One item a batch can act on. A file is a leaf. A folder is a composite that holds its children.
 */
interface MediaNode
{
    /**
     * Writes the item into the zip. `$directory` is the parent path, or null at the top level.
     */
    public function addToZip(ZipSink $zip, ?string $directory): void;

    /**
     * Moves the item into the folder, or to the root when `$folderId` is null.
     */
    public function move(?int $folderId, MediaBatchReport $report): void;

    /**
     * Moves the item to the trash. A folder also trashes everything inside it.
     */
    public function trash(MediaBatchReport $report): void;

    /** @return 'file'|'folder' */
    public function type(): string;

    public function id(): string;

    public function name(): string;
}
