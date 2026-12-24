<?php

namespace App\Models;

use App\Enums\ModelStatusEnum;
use App\Enums\ModuleEnum;
use Carbon\CarbonImmutable;
use Database\Factories\ModuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Tagler\Modules\Auth\Concerns\HasActivityLogs;
use Tagler\Modules\Auth\Models\ActivityLog;

/**
 * The stored state of a module. Read it through `modules()`, which also covers a module without a row.
 *
 * @property int $id
 * @property ModuleEnum $name
 * @property string $title A translation key
 * @property string $description A translation key
 * @property bool $is_toggleable
 * @property ModelStatusEnum $status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, ActivityLog> $activities
 * @property-read int|null $activities_count
 *
 * @mixin \Eloquent
 */
#[Fillable(['name', 'title', 'description', 'is_toggleable', 'status'])]
class Module extends Model
{
    /** @use HasFactory<ModuleFactory> */
    use HasActivityLogs, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => ModuleEnum::class,
            'is_toggleable' => 'boolean',
            'status' => ModelStatusEnum::class,
        ];
    }
}
