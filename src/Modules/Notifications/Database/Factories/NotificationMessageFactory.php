<?php

namespace Tagler\Modules\Notifications\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tagler\Modules\Notifications\Enums\NotificationAudienceEnum;
use Tagler\Modules\Notifications\Enums\NotificationChannelEnum;
use Tagler\Modules\Notifications\Enums\NotificationStatusEnum;
use Tagler\Modules\Notifications\Models\NotificationMessage;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;

/**
 * Creates an email draft for all subscribers.
 *
 * @extends Factory<NotificationMessage>
 */
class NotificationMessageFactory extends Factory
{
    protected $model = NotificationMessage::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'body' => '<p>'.fake()->sentence().'</p>',
            'body_format' => BodyFormatEnum::Html,
            'push_text' => fake()->text(100),
            'channels' => [NotificationChannelEnum::Email],
            'audience' => NotificationAudienceEnum::All,
            'status' => NotificationStatusEnum::Draft,
        ];
    }

    public function onChannels(NotificationChannelEnum ...$channels): static
    {
        return $this->state(['channels' => $channels]);
    }

    public function scheduled(\DateTimeInterface $at): static
    {
        return $this->state(['status' => NotificationStatusEnum::Scheduled, 'scheduled_at' => $at]);
    }
}
