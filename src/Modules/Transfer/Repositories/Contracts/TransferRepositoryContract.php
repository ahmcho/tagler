<?php

namespace Tagler\Modules\Transfer\Repositories\Contracts;

use Closure;
use Illuminate\Support\LazyCollection;
use Tagler\Modules\Transfer\Enums\TransferTableEnum;

interface TransferRepositoryContract
{
    /**
     * Runs the callback in a transaction that sees the data of one moment, also when somebody edits it.
     *
     * @template TResult
     *
     * @param  Closure(): TResult  $callback
     * @return TResult
     */
    public function snapshot(Closure $callback): mixed;

    /**
     * Runs the callback in a transaction that stops every other write to the tables. Reads continue.
     *
     * @param  Closure(): void  $callback
     */
    public function replace(Closure $callback): void;

    /**
     * The number of the open database transaction.
     */
    public function transactionId(): string;

    /**
     * `committed`, `aborted` or `in progress`.
     */
    public function transactionStatus(string $id): ?string;

    /**
     * @return list<string>
     */
    public function migrations(): array;

    /**
     * @return list<string>
     */
    public function columns(TransferTableEnum $table): array;

    /**
     * The rows that belong in the zip, one at a time.
     *
     * @return LazyCollection<int, array<string, mixed>>
     */
    public function rows(TransferTableEnum $table): LazyCollection;

    /**
     * The users that a row or a post revision names.
     *
     * @return list<array{id: int, email: string}>
     */
    public function referencedUsers(): array;

    /**
     * @param  list<string>  $emails
     * @return array<string, int> email in lowercase => id
     */
    public function userIdsByEmail(array $emails): array;

    /**
     * Every role except the Admin role.
     *
     * @return list<array{name: string, permissions: list<string>}>
     */
    public function roles(): array;

    /**
     * Adds or updates a role by its name. The Admin role never changes. Unknown permissions are left out.
     *
     * @param  list<string>  $permissions
     */
    public function saveRole(string $name, array $permissions): void;

    /**
     * Deletes the rows that the import replaces. The rows of users stay, except their media links.
     */
    public function clear(): void;

    /**
     * @param  list<array<string, mixed>>  $rows
     */
    public function insert(TransferTableEnum $table, array $rows): void;

    /**
     * Continues the ids after the highest imported one. A raw insert with an id does not move the sequence.
     */
    public function resetSequences(): void;

    /**
     * The media of users, for example avatars, by the uuid of the file.
     *
     * @return list<array{uuid: string, user_id: int, collection: string, position: int}>
     */
    public function userMedia(): array;

    /**
     * Links the media of users again. A file that no longer exists is left out.
     *
     * @param  list<array{uuid: string, user_id: int, collection: string, position: int}>  $links
     */
    public function restoreUserMedia(array $links): void;
}
