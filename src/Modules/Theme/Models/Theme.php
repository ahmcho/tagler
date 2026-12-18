<?php

namespace Tagler\Modules\Theme\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tagler\Modules\Theme\Database\Factories\ThemeFactory;

/**
 * One installed theme. Its layouts, partials, templates, content blocks and assets are ThemeSource rows.
 *
 * `settings_schema` lists the setting definitions from theme.json, each with its `key`. It is a list, because jsonb
 * does not keep the key order of an object. `settings_values` maps each setting key to its
 * stored value; missing keys use the default. At most one theme is active (a partial unique index).
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $version
 * @property string|null $description
 * @property string|null $author
 * @property list<array{key: string, type: string, label: string, default: string, options: array<string, string>}>|null $settings_schema
 * @property array<string, string>|null $settings_values
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, ThemeSource> $sources
 * @property-read int|null $sources_count
 *
 * @method static \Tagler\Modules\Theme\Database\Factories\ThemeFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Theme newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Theme newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Theme query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Theme whereAuthor($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Theme whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Theme whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Theme whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Theme whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Theme whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Theme whereSettingsSchema($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Theme whereSettingsValues($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Theme whereSlug($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Theme whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Theme whereVersion($value)
 *
 * @mixin \Eloquent
 */
#[Table(name: 'themes')]
#[UseFactory(ThemeFactory::class)]
#[Fillable(['slug', 'name', 'version', 'description', 'author', 'settings_schema', 'settings_values', 'is_active'])]
class Theme extends Model
{
    /** @use HasFactory<ThemeFactory> */
    use HasFactory;

    /**
     * @return HasMany<ThemeSource, $this>
     */
    public function sources(): HasMany
    {
        return $this->hasMany(ThemeSource::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settings_schema' => 'array',
            'settings_values' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
