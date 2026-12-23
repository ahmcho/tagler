<?php

namespace Tagler\Modules\Media\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Media\Models\Media;

interface MediaRepositoryContract extends EloquentRepositoryContract
{
    /**
     * @param  array{category?: ?string, search?: ?string, folder?: int|string|null, visibility?: ?string, uploaded_by?: ?int, created_from?: ?string, created_to?: ?string, sort?: string, trashed?: bool}  $filters
     * @return LengthAwarePaginator<int, Media>
     */
    public function paginateLibrary(array $filters, int $perPage): LengthAwarePaginator;

    /**
     * @return Collection<int, object{category: string, files: int, bytes: int}>
     */
    public function usageByCategory(): Collection;

    public function findByUuid(string $uuid): ?Media;

    /**
     * A public image with the same content that is not in the trash.
     */
    public function findPublicByChecksum(string $checksum): ?Media;

    public function countAttachments(Media $media): int;

    /**
     * @return Collection<int, object{mediable_type: string, mediable_id: int, collection: string, position: int}>
     */
    public function attachments(Media $media): Collection;

    /**
     * Creates a row from server-built attributes. Storage paths and checksums are not fillable.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function createFromUpload(array $attributes): Media;

    /**
     * Updates the physical location and visibility. Only the service calls this.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function relocate(Media $media, array $attributes): Media;

    /**
     * Updates processing state and metadata. Only the processing service calls this.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateSystemFields(Media $media, array $attributes): Media;

    public function findIncludingTrashed(int $id): ?Media;

    /**
     * Live files by default. Set `$onlyTrashed` to read the trash.
     *
     * @param  list<string>  $uuids
     * @return Collection<int, Media>
     */
    public function findManyByUuids(array $uuids, bool $onlyTrashed = false): Collection;

    /**
     * Live files in the given folders, for building a zip or a batch.
     *
     * @param  list<int>  $folderIds
     * @return Collection<int, Media>
     */
    public function filesInFolders(array $folderIds): Collection;

    /**
     * Trashed files keep their folder id, which blocks deleting the folder. This moves them to the root.
     */
    public function detachTrashedFromFolder(int $folderId): void;
}
