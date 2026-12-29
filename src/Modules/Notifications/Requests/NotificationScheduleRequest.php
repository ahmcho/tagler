<?php

namespace Tagler\Modules\Notifications\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Carbon;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Pages\Concerns\HasPublishSchedule;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

/**
 * The date and time of a send, in the timezone of the settings.
 */
class NotificationScheduleRequest extends AppFormRequest
{
    use HasPublishSchedule;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'publish_date' => ['required', 'date_format:Y-m-d'],
            'publish_time' => ['required', 'date_format:H:i'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'publish_date' => __('translations.notifications.send_date'),
            'publish_time' => __('translations.notifications.send_time'),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [fn (Validator $validator) => $this->checkPublishInFuture($validator, __('notifications.errors.schedule_in_past'))];
    }

    /**
     * The moment in the timezone of the stored dates.
     */
    public function sendAt(): Carbon
    {
        $payload = $this->validated();

        return Carbon::parse("{$payload['publish_date']} {$payload['publish_time']}", LocalDateFormatter::timezone())
            ->setTimezone(config('app.timezone'));
    }
}
