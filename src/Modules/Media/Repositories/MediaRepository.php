<?php

namespace Tagler\Modules\Media\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Tagler\Crud\Repositories\EloquentRepository;
use Tagler\Modules\Media\Enums\MediaCategoryEnum;
use Tagler\Modules\Media\Enums\MediaVisibilityEnum;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;

class MediaRepository extends EloquentRepository implements MediaRepositoryContract
{
    /** @var Media */
    protected $model;

    public function __construct(Media $model)
    {
        parent::__construct($model);
    }

    public function paginateLibrary(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $this->model->newQuery()->with('uploader:id,name');

        if ($filters['trashed'] ?? false) {
            $query->onlyTrashed();
        }

        $this->applyLibraryFilters($query, $filters);
        $this->applyLibrarySort($query, (string) ($filters['sort'] ?? 'created_desc'));

        return $query->paginate($perPage);
    }

    public function usageByCategory(): Collection
    {
        /** @var Collection<int, object{category: string, files: int, bytes: int}> $usage */
        $usage = $this->model->newQuery()
            ->select(['mime_type', DB::raw('COUNT(*) as files'), DB::raw('COALESCE(SUM(size), 0) as bytes')])
            ->groupBy('mime_type')
            ->get()
            ->groupBy(fn (Media $row): string => MediaCategoryEnum::fromMimeType($row->mime_type)->value)
            ->map(fn (Collection $rows, string $category): object => (object) [
                'category' => $category,
                'files' => (int) $rows->sum('files'),
                'bytes' => (int) $rows->sum('bytes'),
            ])
            ->values();

        return $usage;
    }

    public function findByUuid(string $uuid): ?Media
    {
        return $this->model->newQuery()->where('uuid', $uuid)->first();
    }

    public function findPublicByChecksum(string $checksum): ?Media
    {
        return $this->model->newQuery()
            ->where('checksum', $checksum)
            ->where('visibility', MediaVisibilityEnum::Public)
            ->orderBy('id')
            ->first();
    }

    public function countAttachments(Media $media): int
    {
        return DB::table('mediables')->where('media_id', $media->getKey())->count();
    }

    public function attachments(Media $media): Collection
    {
        /** @var Collection<int, object{mediable_type: string, mediable_id: int, collection: string, position: int}> $attachments */
        $attachments = DB::table('mediables')
            ->where('media_id', $media->getKey())
            ->orderBy('mediable_type')
            ->orderBy('mediable_id')
            ->orderBy('position')
            ->get(['mediable_type', 'mediable_id', 'collection', 'position']);

        return $attachments;
    }

    public function createFromUpload(array $attributes): Media
    {
        $media = $this->model->newInstance();
        $media->forceFill($attributes)->save();

        return $media->refresh();
    }

    public function relocate(Media $media, array $attributes): Media
    {
        $media->forceFill($attributes)->save();

        return $media->refresh();
    }

    public function updateSystemFields(Media $media, array $attributes): Media
    {
        $media->forceFill($attributes)->save();

        return $media->refresh();
    }

    public function findIncludingTrashed(int $id): ?Media
    {
        return $this->model->newQuery()->withTrashed()->whereKey($id)->first();
    }

    public function findManyByUuids(array $uuids, bool $onlyTrashed = false): Collection
    {
        return $this->model->newQuery()
            ->when($onlyTrashed, fn (Builder $query) => $query->onlyTrashed())
            ->whereIn('uuid', $uuids)
            ->get();
    }

    public function filesInFolders(array $folderIds): Collection
    {
        return $this->model->newQuery()->whereIn('folder_id', $folderIds)->orderBy('original_name')->get();
    }

    public function detachTrashedFromFolder(int $folderId): void
    {
        $this->model->newQuery()->onlyTrashed()->where('folder_id', $folderId)->update(['folder_id' => null]);
    }

    /**
     * @param  Builder<Media>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyLibraryFilters(Builder $query, array $filters): void
    {
        $this->applyCategoryFilter($query, $filters);
        $this->applySearchFilter($query, $filters);
        $this->applyFolderFilter($query, $filters);
        $this->applyVisibilityFilter($query, $filters);
        $this->applyUploaderFilter($query, $filters);
        $this->applyCreatedDateFilters($query, $filters);
    }

    /**
     * @param  Builder<Media>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyCategoryFilter(Builder $query, array $filters): void
    {
        if (($filters['category'] ?? null) !== null) {
            $this->applyCategory($query, MediaCategoryEnum::from($filters['category']));
        }
    }

    /**
     * Matches the term in the original name or the title, ignoring case.
     *
     * @param  Builder<Media>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applySearchFilter(Builder $query, array $filters): void
    {
        if (($filters['search'] ?? null) === null) {
            return;
        }

        $term = '%'.addcslashes((string) $filters['search'], '%_\\').'%';

        $query->where(function (Builder $query) use ($term): void {
            $query->whereRaw('original_name ILIKE ?', [$term])->orWhereRaw('title ILIKE ?', [$term]);
        });
    }

    /**
     * A folder key with a null value means the root folder, which is stored as a null folder_id.
     *
     * @param  Builder<Media>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyFolderFilter(Builder $query, array $filters): void
    {
        if (! array_key_exists('folder', $filters)) {
            return;
        }

        if (($filters['folder'] ?? null) === null) {
            $query->whereNull('folder_id');

            return;
        }

        $query->where('folder_id', (int) $filters['folder']);
    }

    /**
     * @param  Builder<Media>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyVisibilityFilter(Builder $query, array $filters): void
    {
        if (($filters['visibility'] ?? null) !== null) {
            $query->where('visibility', $filters['visibility']);
        }
    }

    /**
     * @param  Builder<Media>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyUploaderFilter(Builder $query, array $filters): void
    {
        if (($filters['uploaded_by'] ?? null) !== null) {
            $query->where('uploaded_by', (int) $filters['uploaded_by']);
        }
    }

    /**
     * @param  Builder<Media>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyCreatedDateFilters(Builder $query, array $filters): void
    {
        if (($filters['created_from'] ?? null) !== null) {
            $query->whereDate('created_at', '>=', $filters['created_from']);
        }

        if (($filters['created_to'] ?? null) !== null) {
            $query->whereDate('created_at', '<=', $filters['created_to']);
        }
    }

    /**
     * @param  Builder<Media>  $query
     */
    private function applyCategory(Builder $query, MediaCategoryEnum $category): void
    {
        match ($category) {
            MediaCategoryEnum::Pictures => $query->where('mime_type', 'like', 'image/%'),
            MediaCategoryEnum::Videos => $query->where('mime_type', 'like', 'video/%'),
            MediaCategoryEnum::Audio => $query->where('mime_type', 'like', 'audio/%'),
            MediaCategoryEnum::Documents => $query->whereIn('mime_type', MediaCategoryEnum::documentMimeTypes()),
            MediaCategoryEnum::Other => $query
                ->where('mime_type', 'not like', 'image/%')
                ->where('mime_type', 'not like', 'video/%')
                ->where('mime_type', 'not like', 'audio/%')
                ->whereNotIn('mime_type', MediaCategoryEnum::documentMimeTypes()),
        };
    }

    /**
     * @param  Builder<Media>  $query
     */
    private function applyLibrarySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'created_asc' => $query->orderBy('created_at')->orderBy('id'),
            'name_asc' => $query->orderBy('original_name')->orderBy('id'),
            'name_desc' => $query->orderByDesc('original_name')->orderByDesc('id'),
            'size_asc' => $query->orderBy('size')->orderBy('id'),
            'size_desc' => $query->orderByDesc('size')->orderByDesc('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };
    }
}
