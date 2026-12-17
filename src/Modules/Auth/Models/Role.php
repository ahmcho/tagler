<?php

namespace Tagler\Modules\Auth\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Spatie\Permission\Models\Role as SpatieRole;
use Tagler\Modules\Auth\Concerns\HasActivityLogs;
use Tagler\Modules\Settings\Concerns\HasLocalDates;

#[Fillable(['name', 'guard_name'])]
class Role extends SpatieRole
{
    use HasActivityLogs, HasLocalDates;
}
