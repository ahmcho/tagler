<?php

namespace Tagler\Modules\Transfer\Repositories;

use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\LazyCollection;
use Tagler\Modules\Transfer\Enums\TransferTableEnum;
use Tagler\Modules\Transfer\Repositories\Contracts\TransferRepositoryContract;

/**
 * Copies whole tables, so it uses plain rows. Models would run observers, casts and one activity log entry for each
 * row. It fronts no single model, so it does not extend EloquentRepository.
 */
class TransferRepository implements TransferRepositoryContract
{
    private const string USER = 'user';

    public function snapshot(Closure $callback): mixed
    {
        return DB::transaction(function () use ($callback): mixed {
            // Only the outer transaction can set its level. A test already runs in one.
            if (DB::transactionLevel() === 1) {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            }

            return $callback();
        });
    }

    public function replace(Closure $callback): void
    {
        DB::transaction(function () use ($callback): void {
            $tables = array_map(fn (TransferTableEnum $table): string => '"'.$table->value.'"', TransferTableEnum::cases());
            DB::statement('LOCK TABLE '.implode(', ', $tables).' IN SHARE ROW EXCLUSIVE MODE');

            $callback();
        });
    }

    public function transactionId(): string
    {
        return (string) DB::scalar('select pg_current_xact_id()::text');
    }

    public function transactionStatus(string $id): ?string
    {
        return DB::scalar('select pg_xact_status(?::xid8)', [$id]);
    }

    public function migrations(): array
    {
        return array_values(DB::table('migrations')->orderBy('migration')->pluck('migration')->all());
    }

    public function columns(TransferTableEnum $table): array
    {
        return Schema::getColumnListing($table->value);
    }

    public function rows(TransferTableEnum $table): LazyCollection
    {
        $query = DB::table($table->value)->when(
            $table->morphColumn(),
            fn (Builder $query, string $column): Builder => $query->where($column, '!=', self::USER),
        );

        foreach ($table->keyColumns() as $column) {
            $query->orderBy($column);
        }

        return $query->lazy(500)->map(fn (object $row): array => $this->toArray($row));
    }

    public function referencedUsers(): array
    {
        $ids = DB::table('post_revisions')->selectRaw("(snapshot->>'author_id')::bigint as id");

        foreach (TransferTableEnum::cases() as $table) {
            if ($table->userColumn() !== null) {
                $ids->union(DB::table($table->value)->select($table->userColumn().' as id'));
            }
        }

        return array_values(DB::table('users')
            ->whereIn('id', DB::query()->fromSub($ids, 'referenced')->select('id'))
            ->orderBy('id')
            ->get(['id', 'email'])
            ->map(fn (object $user): array => ['id' => (int) $user->id, 'email' => (string) $user->email])
            ->all());
    }

    public function userIdsByEmail(array $emails): array
    {
        return DB::table('users')
            ->whereIn(DB::raw('lower(email)'), array_map(strtolower(...), $emails))
            ->orderBy('id')
            ->get(['id', 'email'])
            ->mapWithKeys(fn (object $user): array => [strtolower((string) $user->email) => (int) $user->id])
            ->all();
    }

    public function roles(): array
    {
        $permissions = DB::table('role_has_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
            ->orderBy('permissions.name')
            ->get(['role_id', 'permissions.name'])
            ->groupBy('role_id');

        return array_values(DB::table('roles')
            ->where('name', '!=', config('modules.auth.admin_role_name'))
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (object $role): array => [
                'name' => (string) $role->name,
                'permissions' => array_values($permissions->get($role->id, collect())->pluck('name')->all()),
            ])
            ->all());
    }

    public function saveRole(string $name, array $permissions): void
    {
        if ($name === config('modules.auth.admin_role_name')) {
            return;
        }

        DB::table('roles')->insertOrIgnore(['name' => $name, 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        $roleId = DB::table('roles')->where(['name' => $name, 'guard_name' => 'web'])->value('id');

        DB::table('role_has_permissions')->where('role_id', $roleId)->delete();
        DB::table('role_has_permissions')->insertUsing(
            ['permission_id', 'role_id'],
            DB::table('permissions')->select('id')->selectRaw('?::bigint', [$roleId])
                ->whereIn('name', $permissions)->where('guard_name', 'web'),
        );
    }

    public function clear(): void
    {
        foreach (array_reverse(TransferTableEnum::cases()) as $table) {
            if ($table === TransferTableEnum::MediaFolders) {
                $this->clearFolders();

                continue;
            }

            DB::table($table->value)
                ->when($table->morphColumn(), fn (Builder $query, string $column): Builder => $query->where($column, '!=', self::USER))
                ->delete();
        }
    }

    public function insert(TransferTableEnum $table, array $rows): void
    {
        DB::table($table->value)->insert($rows);
    }

    public function resetSequences(): void
    {
        foreach (TransferTableEnum::cases() as $table) {
            if ($table->keyColumns() !== ['id'] || $table->morphColumn() !== null) {
                continue;
            }

            // A sequence does not roll back, so it only ever moves up.
            DB::statement(<<<SQL
                SELECT setval(sequence, GREATEST(nextval(sequence), (SELECT COALESCE(MAX(id), 0) + 1 FROM "{$table->value}")), false)
                FROM (SELECT pg_get_serial_sequence('{$table->value}', 'id')::regclass AS sequence) AS sequences
                SQL);
        }
    }

    public function userMedia(): array
    {
        return array_values(DB::table('mediables')
            ->join('media', 'media.id', '=', 'mediables.media_id')
            ->where('mediable_type', self::USER)
            ->orderBy('mediables.id')
            ->get(['media.uuid', 'mediable_id', 'mediables.collection', 'position'])
            ->map(fn (object $row): array => [
                'uuid' => (string) $row->uuid,
                'user_id' => (int) $row->mediable_id,
                'collection' => (string) $row->collection,
                'position' => (int) $row->position,
            ])
            ->all());
    }

    public function restoreUserMedia(array $links): void
    {
        $ids = DB::table('media')->whereIn('uuid', array_column($links, 'uuid'))->pluck('id', 'uuid');

        DB::table('mediables')->insert(array_values(array_map(fn (array $link): array => [
            'media_id' => $ids[$link['uuid']],
            'mediable_type' => self::USER,
            'mediable_id' => $link['user_id'],
            'collection' => $link['collection'],
            'position' => $link['position'],
            'created_at' => now(),
            'updated_at' => now(),
        ], array_filter($links, fn (array $link): bool => $ids->has($link['uuid'])))));
    }

    /**
     * A folder with children cannot be deleted, not even together with them, so this deletes the lowest level each time.
     */
    private function clearFolders(): void
    {
        do {
            $deleted = DB::table('media_folders')
                ->whereNotIn('id', DB::table('media_folders as children')->whereNotNull('parent_id')->select('parent_id'))
                ->delete();
        } while ($deleted > 0);
    }

    /**
     * @return array<string, mixed>
     */
    private function toArray(object $row): array
    {
        $values = [];

        foreach (get_object_vars($row) as $column => $value) {
            $values[(string) $column] = $value;
        }

        return $values;
    }
}
