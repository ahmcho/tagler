<?php

namespace Tagler\Modules\Media\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tagler\Modules\Auth\Concerns\HasActivityLogs;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Media\Database\Factories\MediaFolderFactory;

/**
 * A logical folder. Folders are an adjacency list and never map to a storage path.
 *
 * @property int $id
 * @property int|null $parent_id
 * @property string $name
 * @property int|null $created_by
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Collection<int, ActivityLog> $activities
 * @property-read int|null $activities_count
 * @property-read Collection<int, MediaFolder> $children
 * @property-read int|null $children_count
 * @property-read User|null $creator
 * @property-read Collection<int, Media> $files
 * @property-read int|null $files_count
 * @property-read MediaFolder|null $parent
 *
 * @method static \Tagler\Modules\Media\Database\Factories\MediaFolderFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MediaFolder newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MediaFolder newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MediaFolder query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MediaFolder whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MediaFolder whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MediaFolder whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MediaFolder whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MediaFolder whereParentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|MediaFolder whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
#[Table(name: 'media_folders')]
#[UseFactory(MediaFolderFactory::class)]
#[Fillable(['parent_id', 'name', 'created_by'])]
class MediaFolder extends Model
{
    /** @use HasFactory<MediaFolderFactory> */
    use HasActivityLogs, HasFactory;

    /**
     * @return BelongsTo<MediaFolder, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(MediaFolder::class, 'parent_id');
    }

    /**
     * @return HasMany<MediaFolder, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(MediaFolder::class, 'parent_id');
    }

    /**
     * @return HasMany<Media, $this>
     */
    public function files(): HasMany
    {
        return $this->hasMany(Media::class, 'folder_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
