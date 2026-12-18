<?php

namespace Tagler\Modules\Media\Support\Nodes;

use Illuminate\Support\Collection;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Models\MediaFolder;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use Tagler\Modules\Media\Services\Contracts\MediaFolderServiceContract;
use Tagler\Modules\Media\Services\Contracts\MediaServiceContract;

/**
 * Turns a selection of file and folder ids into the node tree the batch operations walk.
 *
 * A selected folder that sits inside another selected folder is not a root, because its parent
 * already covers it. A selected file that lives inside a selected folder is not a root either.
 */
class MediaNodeFactory
{
    public function __construct(
        private readonly MediaFolderServiceContract $folders,
        private readonly MediaRepositoryContract $files,
        private readonly MediaServiceContract $fileService,
    ) {}

    /**
     * @param  list<string>  $uuids
     * @param  list<int>  $folderIds
     * @return list<MediaNode>
     */
    public function build(array $uuids, array $folderIds): array
    {
        $foldersById = $this->folders->allFolders()->keyBy('id');
        $childFolders = $foldersById->groupBy(fn (MediaFolder $folder): int => $folder->parent_id ?? 0);

        $selectedFolderIds = array_flip(array_intersect($folderIds, $foldersById->keys()->all()));
        $rootIds = array_keys(array_filter(
            $selectedFolderIds,
            fn (int $folderId): bool => ! $this->hasSelectedAncestor($folderId, $selectedFolderIds, $foldersById),
            ARRAY_FILTER_USE_KEY,
        ));

        $subtreeIds = [];
        foreach ($rootIds as $rootId) {
            $this->collectSubtreeIds($rootId, $childFolders, $subtreeIds);
        }

        $filesByFolder = $this->files->filesInFolders($subtreeIds)->groupBy('folder_id');

        $nodes = [];
        foreach ($rootIds as $rootId) {
            /** @var MediaFolder $folder Every root id is a key of $foldersById. */
            $folder = $foldersById[$rootId];
            $nodes[] = $this->folderNode($folder, $childFolders, $filesByFolder);
        }

        $subtreeSet = array_flip($subtreeIds);

        foreach ($this->files->findManyByUuids($uuids) as $file) {
            if (! isset($subtreeSet[$file->folder_id])) {
                $nodes[] = new MediaFileNode($file, $this->fileService);
            }
        }

        return $nodes;
    }

    /**
     * @param  array<int, int>  $selectedFolderIds  Ids as keys.
     * @param  Collection<int, MediaFolder>  $foldersById
     */
    private function hasSelectedAncestor(int $folderId, array $selectedFolderIds, Collection $foldersById): bool
    {
        $parentId = $foldersById[$folderId]?->parent_id;

        while ($parentId !== null) {
            if (isset($selectedFolderIds[$parentId])) {
                return true;
            }

            $parentId = $foldersById->get($parentId)?->parent_id;
        }

        return false;
    }

    /**
     * @param  Collection<int, Collection<int, MediaFolder>>  $childFolders
     * @param  list<int>  $subtreeIds
     */
    private function collectSubtreeIds(int $folderId, Collection $childFolders, array &$subtreeIds): void
    {
        $subtreeIds[] = $folderId;

        foreach ($childFolders->get($folderId, []) as $child) {
            $this->collectSubtreeIds($child->getKey(), $childFolders, $subtreeIds);
        }
    }

    /**
     * @param  Collection<int, Collection<int, MediaFolder>>  $childFolders
     * @param  Collection<int|string, Collection<int, Media>>  $filesByFolder
     */
    private function folderNode(MediaFolder $folder, Collection $childFolders, Collection $filesByFolder): MediaFolderNode
    {
        $children = [];

        foreach ($childFolders->get($folder->getKey(), []) as $child) {
            $children[] = $this->folderNode($child, $childFolders, $filesByFolder);
        }

        foreach ($filesByFolder->get($folder->getKey(), []) as $file) {
            $children[] = new MediaFileNode($file, $this->fileService);
        }

        return new MediaFolderNode($folder, $children, $this->folders, $this->files);
    }
}
