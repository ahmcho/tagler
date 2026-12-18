<?php

namespace Tagler\Modules\Theme\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tagler\Modules\Theme\Database\Factories\ThemeSourceFactory;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;

/**
 * One file of a theme. `name` has no extension: `default` for layouts/default.twig, `css/theme.css` keeps its
 * path for an asset. Only a content block has a locale.
 *
 * @property int $id
 * @property int $theme_id
 * @property ThemeSourceTypeEnum $type
 * @property string $name
 * @property string|null $locale
 * @property string $body
 * @property-read Theme $theme
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, ThemeSourceRevision> $revisions
 * @property-read int|null $revisions_count
 *
 * @method static \Tagler\Modules\Theme\Database\Factories\ThemeSourceFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSource newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSource newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSource query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSource whereBody($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSource whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSource whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSource whereLocale($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSource whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSource whereThemeId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSource whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ThemeSource whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
#[Table(name: 'theme_sources')]
#[UseFactory(ThemeSourceFactory::class)]
#[Fillable(['theme_id', 'type', 'name', 'locale', 'body'])]
class ThemeSource extends Model
{
    /** @use HasFactory<ThemeSourceFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Theme, $this>
     */
    public function theme(): BelongsTo
    {
        return $this->belongsTo(Theme::class);
    }

    /**
     * @return HasMany<ThemeSourceRevision, $this>
     */
    public function revisions(): HasMany
    {
        return $this->hasMany(ThemeSourceRevision::class);
    }

    /**
     * A readable reference such as `partial/header` or `content/intro.en`, used in audit entries and errors.
     */
    public function label(): string
    {
        return $this->type->value.'/'.$this->name.($this->locale === null ? '' : '.'.$this->locale);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ThemeSourceTypeEnum::class,
        ];
    }
}
