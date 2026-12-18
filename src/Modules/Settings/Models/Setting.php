<?php

namespace Tagler\Modules\Settings\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Tagler\Modules\Auth\Concerns\HasActivityLogs;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Settings\Concerns\HasLocalDates;
use Tagler\Modules\Settings\Enums\InputValueTypeEnum;

/**
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property InputValueTypeEnum $type
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, ActivityLog> $activities
 * @property-read int|null $activities_count
 *
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereType($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Setting whereValue($value)
 *
 * @mixin \Eloquent
 */
#[Fillable(['key', 'value', 'type'])]
class Setting extends Model
{
    use HasActivityLogs, HasLocalDates;

    /**
     * Casts the stored value to its declared PHP type. A File value is resolved to a root-relative URL,
     * unless it is a bundled public asset path that starts with "/".
     *
     * @return string|int|bool|array<array-key, mixed>|null
     */
    public function typedValue(): string|int|bool|array|null
    {
        return match ($this->type) {
            InputValueTypeEnum::Integer => $this->value !== null ? (int) $this->value : null,
            InputValueTypeEnum::Boolean => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            InputValueTypeEnum::Json => $this->value !== null ? json_decode($this->value, true) : null,
            InputValueTypeEnum::String => $this->value,
            InputValueTypeEnum::File => $this->value === null || str_starts_with($this->value, '/')
                ? $this->value
                : '/storage/'.$this->value,
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => InputValueTypeEnum::class,
        ];
    }
}
