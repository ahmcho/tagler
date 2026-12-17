<?php

namespace Tagler\Modules\Auth\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Spatie\Permission\Models\Permission as SpatiePermission;
use Tagler\Modules\Settings\Concerns\HasLocalDates;

/**
 * @property string|null $description
 */
#[Fillable(['name', 'guard_name', 'description'])]
class Permission extends SpatiePermission
{
    use HasLocalDates;
}
