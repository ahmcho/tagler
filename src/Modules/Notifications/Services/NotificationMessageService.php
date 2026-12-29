<?php

namespace Tagler\Modules\Notifications\Services;

use Carbon\CarbonInterface;
use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tagler\Crud\Requests\RequestParser;
use Tagler\Crud\Services\BaseCrudService;
use Tagler\Modules\Notifications\Enums\NotificationAudienceEnum;
use Tagler\Modules\Notifications\Enums\NotificationChannelEnum;
use Tagler\Modules\Notifications\Enums\NotificationStatusEnum;
use Tagler\Modules\Notifications\Exceptions\NotificationStatusException;
use Tagler\Modules\Notifications\Models\NotificationMessage;
use Tagler\Modules\Notifications\Notifications\TestMessage;
use Tagler\Modules\Notifications\Repositories\Contracts\NotificationDeliveryRepositoryContract;
use Tagler\Modules\Notifications\Repositories\Contracts\NotificationMessageRepositoryContract;
use Tagler\Modules\Notifications\Services\Contracts\NotificationMessageServiceContract;
use Tagler\Modules\Notifications\Support\NotificationStrategyFactory;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;
use Tagler\Modules\Pages\Support\PageHtmlSanitizer;

/**
 * Owns the text and the status of a message. `DeliveryService` does the sending.
 */
class NotificationMessageService extends BaseCrudService implements NotificationMessageServiceContract
{
    public function __construct(
        private readonly NotificationMessageRepositoryContract $messages,
        private readonly NotificationDeliveryRepositoryContract $deliveryRepository,
        private readonly NotificationStrategyFactory $strategies,
        private readonly PageHtmlSanitizer $sanitizer,
    ) {
        parent::__construct($messages);
    }

    public function create(array $payload): Model
    {
        return $this->messages->create([
            ...$this->attributes($payload),
            'status' => NotificationStatusEnum::Draft,
            'created_by' => auth()->id(),
        ]);
    }

    public function update(int|Model $modelOrModelId, array $payload): Model
    {
        /** @var NotificationMessage $message */
        $message = $this->messages->findById($modelOrModelId);

        $this->change($message, [NotificationStatusEnum::Draft, NotificationStatusEnum::Scheduled], fn (NotificationMessage $locked) => $this->messages->update($locked, $this->attributes($payload)));

        return $message->refresh();
    }

    public function delete(int|Model $modelOrModelId): bool
    {
        /** @var NotificationMessage $message */
        $message = $this->messages->findById($modelOrModelId);
        $deletable = Arr::reject(NotificationStatusEnum::cases(), fn (NotificationStatusEnum $status): bool => $status === NotificationStatusEnum::Sending);

        $this->change($message, $deletable, fn (NotificationMessage $locked) => $this->messages->deleteById($locked));

        return true;
    }

    public function send(NotificationMessage $message): void
    {
        $this->change($message, [NotificationStatusEnum::Draft, NotificationStatusEnum::Scheduled], function (NotificationMessage $locked): void {
            $recipients = [];

            foreach ($locked->channels as $channel) {
                $recipients[$channel->value] = $this->deliveryRepository->addRecipients($locked, $channel, $this->strategies->make($channel));
            }

            // A scheduled message has no admin who waits for an answer. It ends as sent, with zero recipients.
            if (array_sum($recipients) === 0 && $locked->status === NotificationStatusEnum::Draft) {
                throw new NotificationStatusException(__('notifications.errors.no_recipients'));
            }

            $this->messages->update($locked, [
                'status' => NotificationStatusEnum::Sending,
                'started_at' => now(),
                'finished_at' => null,
            ]);

            Log::channel('notifications')->info('Notification started.', [
                'message_id' => $locked->id,
                'title' => $locked->title,
                'source' => 'manual',
                'body' => $locked->body,
                'push_text' => $locked->push_text,
                'url' => $locked->url,
                'recipients' => $recipients,
            ]);
        });
    }

    public function schedule(NotificationMessage $message, CarbonInterface $at): void
    {
        $this->change($message, [NotificationStatusEnum::Draft, NotificationStatusEnum::Scheduled], fn (NotificationMessage $locked) => $this->messages->update($locked, [
            'status' => NotificationStatusEnum::Scheduled,
            'scheduled_at' => $at,
        ]));
    }

    public function unschedule(NotificationMessage $message): void
    {
        $this->change($message, [NotificationStatusEnum::Scheduled], fn (NotificationMessage $locked) => $this->messages->update($locked, [
            'status' => NotificationStatusEnum::Draft,
            'scheduled_at' => null,
        ]));
    }

    public function cancel(NotificationMessage $message): void
    {
        $this->change($message, [NotificationStatusEnum::Sending], function (NotificationMessage $locked): void {
            $cancelled = $this->deliveryRepository->cancelOpen($locked);
            $this->messages->update($locked, ['status' => NotificationStatusEnum::Cancelled, 'finished_at' => now()]);

            Log::channel('notifications')->warning('Notification cancelled.', ['message_id' => $locked->id, 'not_sent' => $cancelled]);
        });
    }

    public function retryFailed(NotificationMessage $message): void
    {
        $this->change($message, [NotificationStatusEnum::Sending, NotificationStatusEnum::Sent], function (NotificationMessage $locked): void {
            if ($this->deliveryRepository->retryFailed($locked) === 0) {
                throw new NotificationStatusException(__('notifications.errors.nothing_to_retry'));
            }

            $this->messages->update($locked, ['status' => NotificationStatusEnum::Sending, 'finished_at' => null]);
        });
    }

    public function duplicate(NotificationMessage $message): NotificationMessage
    {
        /** @var NotificationMessage */
        return $this->messages->create([
            ...Arr::only($message->attributesToArray(), ['title', 'body', 'body_format', 'push_text', 'url', 'image', 'channels', 'audience', 'subscriber_ids']),
            'status' => NotificationStatusEnum::Draft,
            'created_by' => auth()->id(),
        ]);
    }

    public function sendTest(NotificationMessage $message): void
    {
        auth()->user()?->notify(new TestMessage($message));
    }

    public function recipientCounts(NotificationMessage $message): array
    {
        return $message->channels
            ->mapWithKeys(fn (NotificationChannelEnum $channel): array => [
                $channel->value => $this->deliveryRepository->countRecipients($message, $this->strategies->make($channel)),
            ])
            ->all();
    }

    public function totals(NotificationMessage $message): array
    {
        return $this->deliveryRepository->totals($message);
    }

    public function deliveries(NotificationMessage $message, RequestParser $requestParser): LengthAwarePaginator
    {
        $options = $this->getQueryOptions($requestParser);

        return $this->deliveryRepository->getAllPaginated(
            conditions: [...$options['conditions'], ['message_id', '=', $message->id]],
            relations: ['subscriber:id,email'],
            sorting: $options['sorting'],
            perPage: $options['perPage'],
        );
    }

    /**
     * Runs a change on the locked row, only when its status is one of the given ones.
     *
     * @param  array<NotificationStatusEnum>  $from
     * @param  Closure(NotificationMessage): mixed  $change
     */
    private function change(NotificationMessage $message, array $from, Closure $change): void
    {
        DB::transaction(function () use ($message, $from, $change): void {
            $locked = $this->messages->lock($message->id);

            if (! in_array($locked->status, $from, true)) {
                throw new NotificationStatusException(__('notifications.errors.status'));
            }

            $change($locked);
        });
    }

    /**
     * HTML is sanitized on save. Markdown is sanitized when it is rendered.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function attributes(array $payload): array
    {
        $attributes = Arr::only($payload, ['title', 'body', 'body_format', 'push_text', 'url', 'image', 'channels', 'audience', 'subscriber_ids']);

        if (($attributes['audience'] ?? null) !== NotificationAudienceEnum::Selected->value) {
            $attributes['subscriber_ids'] = null;
        }

        if ($attributes['body_format'] === BodyFormatEnum::Html->value) {
            $attributes['body'] = $this->sanitizer->sanitize((string) $attributes['body']);
        }

        return $attributes;
    }
}
