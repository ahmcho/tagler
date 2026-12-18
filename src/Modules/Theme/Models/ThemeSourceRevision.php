<?php

namespace Tagler\Modules\Theme\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Tagler\Modules\Theme\Database\Factories\ThemeSourceRevisionFactory;

/**
 * A saved copy of a theme source, taken on each save that changes it. `snapshot` holds `body`.
 *
 * @property int $id
 * @property int $theme_source_id
 * @property int|null $user_id
 * @property array{body: string} $snapshot
 * @property CarbonInterface $created_at
 * @property-read ThemeSource $source
 * @property-read User|null $user
 *
 * @method static \Tagler\Modules\Theme\Database\Factories\ThemeSourceRevisionFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSourceRevision newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSourceRevision newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSourceRevision query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSourceRevision whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSourceRevision whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSourceRevision whereSnapshot($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSourceRevision whereThemeSourceId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSourceRevision whereUserId($value)
 *
 * @mixin \Eloquent
 */
#[Table(name: 'theme_source_revisions')]
#[UseFactory(ThemeSourceRevisionFactory::class)]
#[Fillable(['theme_source_id', 'user_id', 'snapshot'])]
class ThemeSourceRevision extends Model
{
    /** @use HasFactory<ThemeSourceRevisionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<ThemeSource, $this>
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(ThemeSource::class, 'theme_source_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'created_at' => 'datetime',
        ];
    }
}
