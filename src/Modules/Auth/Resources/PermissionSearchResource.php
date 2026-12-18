<?php

namespace Tagler\Modules\Auth\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Auth\Models\Permission;

/**
 * @mixin Permission
 */
class PermissionSearchResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'description' => $this->description === null ? null : __($this->description)];
    }
}
