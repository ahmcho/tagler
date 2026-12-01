<?php

namespace App\Modules\Theme\Models;

use App\Modules\Theme\Database\Factories\ThemeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One theme that the CMS has seen on disk. The package code stays in its folder. This row keeps the name, the
 * version and the saved settings. `settings` maps each setting key to its stored value. Missing keys use the default.
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $version
 * @property string|null $description
 * @property string|null $author
 * @property array<string, string>|null $settings
 */
#[Table(name: 'themes')]
#[UseFactory(ThemeFactory::class)]
#[Fillable(['slug', 'name', 'version', 'description', 'author', 'settings'])]
class Theme extends Model
{
    /** @use HasFactory<ThemeFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }
}
