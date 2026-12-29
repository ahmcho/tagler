<?php

namespace Tagler\Modules\Notifications\Repositories\Contracts;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Tagler\Crud\Repositories\Contracts\EloquentRepositoryContract;
use Tagler\Modules\Notifications\Enums\NotificationStatusEnum;
use Tagler\Modules\Notifications\Models\NotificationMessage;

interface NotificationMessageRepositoryContract extends EloquentRepositoryContract
{
    /**
     * The present row, locked until the end of the transaction. Two admins, or an admin and the command, can then
     * not change the status at the same time.
     */
    public function lock(int $id): NotificationMessage;

    /**
     * @return Collection<int, NotificationMessage>
     */
    public function withStatus(NotificationStatusEnum $status): Collection;

    /**
     * @return Collection<int, NotificationMessage>
     */
    public function dueScheduled(CarbonInterface $now): Collection;

    /**
     * The messages in the status Sending without a delivery that waits or is in the queue.
     *
     * @return Collection<int, NotificationMessage>
     */
    public function completed(): Collection;
}
