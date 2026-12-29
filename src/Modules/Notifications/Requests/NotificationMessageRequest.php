<?php

namespace Tagler\Modules\Notifications\Requests;

use Illuminate\Validation\Rule;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Meta\Rules\SocialImageRule;
use Tagler\Modules\Notifications\Enums\NotificationAudienceEnum;
use Tagler\Modules\Notifications\Enums\NotificationChannelEnum;
use Tagler\Modules\Notifications\Enums\NotificationStatusEnum;
use Tagler\Modules\Pages\Concerns\FiltersQuery;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;

class NotificationMessageRequest extends AppFormRequest
{
    use FiltersQuery;

    protected ?string $sortBy = '-id';

    /** @var array<int, string> */
    protected array $customFilters = ['search'];

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if (! in_array($this->scenario, [self::SCENARIO_INSERT, self::SCENARIO_UPDATE], true)) {
            return [
                'search' => ['nullable', 'string', 'max:255'],
                'status' => ['nullable', Rule::enum(NotificationStatusEnum::class)],
            ];
        }

        return [
            'title' => ['required', 'string', 'max:255'],
            'channels' => ['required', 'array', 'min:1'],
            'channels.*' => ['distinct', Rule::enum(NotificationChannelEnum::class)],
            'body' => [
                'present', $this->hasChannel(NotificationChannelEnum::Email) ? 'required' : 'nullable', 'string', 'max:60000',
            ],
            'body_format' => ['required', Rule::enum(BodyFormatEnum::class)],
            'push_text' => ['present', $this->hasChannel(NotificationChannelEnum::Push) ? 'required' : 'nullable', 'string', 'max:150'],
            'url' => ['present', 'nullable', 'url:http,https', 'max:2048'],
            'image' => ['present', 'nullable', 'uuid', new SocialImageRule],
            'audience' => ['required', Rule::enum(NotificationAudienceEnum::class)],
            'subscriber_ids' => ['nullable', 'array', 'max:1000', Rule::requiredIf(fn (): bool => $this->input('audience') === NotificationAudienceEnum::Selected->value)],
            'subscriber_ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => __('translations.notifications.title_field'),
            'channels' => __('translations.notifications.channels'),
            'body' => __('translations.notifications.body'),
            'push_text' => __('translations.notifications.push_text'),
            'url' => __('translations.notifications.url'),
            'image' => __('translations.notifications.image'),
            'audience' => __('translations.notifications.audience'),
            'subscriber_ids' => __('translations.subscribers.title'),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function sortable(): array
    {
        return ['id', 'title', 'status', 'scheduled_at', 'created_at'];
    }

    private function hasChannel(NotificationChannelEnum $channel): bool
    {
        return in_array($channel->value, (array) $this->input('channels'), true);
    }
}
