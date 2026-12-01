<?php

namespace App\Modules\Theme\Models;

use App\Models\User;
use App\Modules\Theme\Database\Factories\ThemeHistoryFactory;
use App\Modules\Theme\Enums\ThemeHistoryActionEnum;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One entry of a theme's history: installed, updated, activated, or its settings changed.
 *
 * @property int $id
 * @property string $theme_slug
 * @property string $version
 * @property ThemeHistoryActionEnum $action
 * @property int|null $user_id
 * @property CarbonInterface $created_at
 * @property-read User|null $user
 */
#[Table(name: 'theme_histories')]
#[UseFactory(ThemeHistoryFactory::class)]
#[Fillable(['theme_slug', 'version', 'action', 'user_id'])]
class ThemeHistory extends Model
{
    /** @use HasFactory<ThemeHistoryFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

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
            'action' => ThemeHistoryActionEnum::class,
            'created_at' => 'datetime',
        ];
    }
}
