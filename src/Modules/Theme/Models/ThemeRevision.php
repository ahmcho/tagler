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
use Tagler\Modules\Theme\Database\Factories\ThemeRevisionFactory;

/**
 * A saved copy of a whole theme, taken before a replace or a restore changes it. `translations` holds the database
 * rows of `theme.{slug}.*` only, so a restore can delete the rows that were added after it.
 *
 * @property int $id
 * @property int $theme_id
 * @property int|null $user_id
 * @property array{name: string, version: string, description: string|null, author: string|null, settings_schema: list<array<string, mixed>>|null, translations: array<string, array<string, string|null>>, sources: list<array{type: string, name: string, locale: string|null, body: string}>} $snapshot
 * @property CarbonInterface $created_at
 * @property-read User|null $user
 * @property-read Theme $theme
 *
 * @method static \Tagler\Modules\Theme\Database\Factories\ThemeRevisionFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeRevision newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeRevision newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeRevision query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeRevision whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeRevision whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeRevision whereSnapshot($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeRevision whereThemeId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeRevision whereUserId($value)
 *
 * @mixin \Eloquent
 */
#[Table(name: 'theme_revisions')]
#[UseFactory(ThemeRevisionFactory::class)]
#[Fillable(['theme_id', 'user_id', 'snapshot'])]
class ThemeRevision extends Model
{
    /** @use HasFactory<ThemeRevisionFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return BelongsTo<Theme, $this>
     */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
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
