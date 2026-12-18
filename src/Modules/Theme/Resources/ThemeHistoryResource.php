<?php

namespace Tagler\Modules\Theme\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Auth\Models\ActivityLog;
use Tagler\Modules\Theme\Enums\ThemeAuditEventEnum;

/**
 * One entry of a theme's activity history.
 *
 * @mixin ActivityLog
 */
class ThemeHistoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'action' => ThemeAuditEventEnum::tryFrom((string) $this->event)?->label() ?? (string) $this->event,
            'source' => $this->properties->get('source'),
            'version' => (string) $this->properties->get('version'),
            'user' => $this->causer instanceof User ? $this->causer->name : null,
            'created_at' => $this->created_at?->format('Y-m-d H:i'),
        ];
    }
}
