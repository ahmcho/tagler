<?php

namespace Tagler\Modules\Notifications\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Tagler\Modules\Notifications\Enums\SubscriberSourceEnum;
use Tagler\Modules\Notifications\Models\Subscriber;
use Tagler\Modules\Pages\Enums\LocaleEnum;

/**
 * Creates an active subscriber with a confirmed email address.
 *
 * @extends Factory<Subscriber>
 */
class SubscriberFactory extends Factory
{
    protected $model = Subscriber::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'locale' => LocaleEnum::default(),
            'source' => SubscriberSourceEnum::Form,
            'confirmation_sent_at' => now(),
            'email_confirmed_at' => now(),
        ];
    }

    public function unconfirmed(): static
    {
        return $this->state(['email_confirmed_at' => null]);
    }

    public function unsubscribed(): static
    {
        return $this->state(['email_confirmed_at' => null, 'unsubscribed_at' => now()]);
    }

    /**
     * A browser without an email address.
     */
    public function anonymous(): static
    {
        return $this->withBrowser()->state([
            'email' => null,
            'name' => null,
            'source' => SubscriberSourceEnum::Browser,
            'confirmation_sent_at' => null,
            'email_confirmed_at' => null,
        ]);
    }

    /**
     * The keys are valid, so a test can encrypt a message for them.
     */
    public function withBrowser(?string $endpoint = null): static
    {
        return $this->afterCreating(fn (Subscriber $subscriber) => $subscriber->updatePushSubscription(
            $endpoint ?? 'https://fcm.googleapis.com/fcm/send/'.Str::random(20),
            'BNcRdreALRFXTkOOUHK1EtK2wtaz5Ry4YfYCA_0QTpQtUbVlUls0VJXg7A8u-Ts1XbjhazAkj7I99e8QcYP7DkM',
            'tBHItJI5svbpez7KI4CCXg',
        ));
    }
}
