<?php

namespace Tagler\Modules\Theme\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Tagler\Modules\Theme\Database\Factories\ThemeFactory;

/**
 * One installed theme. Its layouts, partials, templates, content blocks and assets are ThemeSource rows.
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
