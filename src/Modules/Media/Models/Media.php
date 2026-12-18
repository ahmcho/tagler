<?php

namespace Tagler\Modules\Media\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\RouteKey;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes as HasSoftDeletes;
use Tagler\Modules\Auth\Concerns\HasActivityLogs;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Media\Database\Factories\MediaFactory;
use Tagler\Modules\Media\Enums\MediaCategoryEnum;
use Tagler\Modules\Media\Enums\MediaProcessingStatusEnum;
use Tagler\Modules\Media\Enums\MediaVisibilityEnum;

/**
 * A stored file. The physical path is server-generated; `original_name` is display only.
 *
 * @property int $id
 * @property string $uuid Public identifier used in references and editor content
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string $file_name
 * @property string $mime_type
 * @property string $extension
 * @property int $size
 * @property string $checksum
 * @property string|null $collection
 * @property int|null $folder_id
 * @property string|null $title
 * @property string|null $alt_text
 * @property string|null $description
 * @property array<string, mixed> $metadata
 * @property MediaVisibilityEnum $visibility
 * @property int|null $link_ttl_minutes Lifetime of signed links in minutes. Null uses the global setting.
 * @property MediaProcessingStatusEnum $processing_status
 * @property string|null $processing_error
 * @property int|null $uploaded_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property CarbonInterface|null $deleted_at
 * @property-read Collection<int, ActivityLog> $activities
 * @property-read int|null $activities_count
 * @property-read MediaCategoryEnum $category
 * @property-read MediaFolder|null $folder
 * @property-read User|null $uploader
 *
 * @method static \Tagler\Modules\Media\Database\Factories\MediaFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereAltText($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereChecksum($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereCollection($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereDisk($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereExtension($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereFileName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereFolderId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereLinkTtlMinutes($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereMetadata($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereMimeType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereOriginalName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media wherePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereProcessingError($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereProcessingStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereSize($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereUploadedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereUuid($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media whereVisibility($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Media withoutTrashed()
 *
 * @mixin \Eloquent
 */
#[Table(name: 'media')]
#[UseFactory(MediaFactory::class)]
#[Fillable(['title', 'alt_text', 'description', 'folder_id', 'visibility', 'link_ttl_minutes'])]
#[RouteKey('uuid')]
class Media extends Model
{
    /** @use HasFactory<MediaFactory> */
    use HasActivityLogs, HasFactory, HasSoftDeletes;

    /**
     * @return BelongsTo<MediaFolder, $this>
     */
    public function folder(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'folder_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
            'link_ttl_minutes' => 'integer',
            'metadata' => 'array',
            'visibility' => MediaVisibilityEnum::class,
            'processing_status' => MediaProcessingStatusEnum::class,
        ];
    }

    /**
     * @return Attribute<MediaCategoryEnum, never>
     */
    protected function category(): Attribute
    {
        return Attribute::get(fn (): MediaCategoryEnum => MediaCategoryEnum::fromMimeType($this->mime_type));
    }
}
