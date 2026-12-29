<?php

namespace Tagler\Modules\Notifications\Requests;

use Illuminate\Validation\Rule;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Notifications\Enums\DeliveryStatusEnum;
use Tagler\Modules\Notifications\Enums\NotificationChannelEnum;
use Tagler\Modules\Pages\Concerns\FiltersQuery;

/**
 * The filters of the delivery list on the page of a message.
 */
class NotificationDeliveryRequest extends AppFormRequest
{
    use FiltersQuery;

    protected ?string $sortBy = 'id';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(DeliveryStatusEnum::class)],
            'channel' => ['nullable', Rule::enum(NotificationChannelEnum::class)],
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function sortable(): array
    {
        return ['id', 'status', 'sent_at'];
    }
}
