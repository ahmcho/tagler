<?php

namespace Tagler\Modules\Translation\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Tagler\Modules\Settings\Concerns\HasLocalDates;
use Tagler\Modules\Translation\Observers\TranslationObserver;

/**
 * @property int $id
 * @property string $lang
 * @property string $group
 * @property string|null $table
 * @property string $key
 * @property string|null $value
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Translation newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Translation newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Translation query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Translation whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Translation whereGroup($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Translation whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Translation whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Translation whereLang($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Translation whereTable($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Translation whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Translation whereValue($value)
 *
 * @mixin \Eloquent
 */
#[Fillable(['lang', 'group', 'table', 'key', 'value'])]
#[ObservedBy([TranslationObserver::class])]
class Translation extends Model
{
    use HasLocalDates;

    /**
     * The table-name candidate of a key: its first segment, for the
     * `translations` group only (`owners.title` -> `owners`). Whether it is
     * an actual table is checked by TranslationRepository::findTableFor().
     */
    public static function tableFromKey(string $group, string $key): ?string
    {
        if ($group !== 'translations' || ! str_contains($key, '.')) {
            return null;
        }

        return Str::before($key, '.');
    }
}
