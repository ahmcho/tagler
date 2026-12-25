<?php

namespace Tagler\Modules\Blog\Services;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PDOException;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Exceptions\BlogImportException;
use Tagler\Modules\Blog\Services\Contracts\BlogDumpServerContract;
use Tagler\Modules\Blog\Support\Import\ConnectionGuard;
use Tagler\Modules\Blog\Support\Import\DumpErrors;
use Tagler\Modules\Blog\Support\Import\DumpReader;

/**
 * Loads a dump with the `mariadb` client. A dump is a program from outside, so two things limit it: the client runs in
 * sandbox mode, because a dump can hold shell commands, and its login can only use the new database.
 */
class BlogDumpServer implements BlogDumpServerContract
{
    public function __construct(
        private readonly ConnectionGuard $guard,
        private readonly DumpReader $reader,
    ) {}

    public function unavailableReason(BlogImportSourceEnum $source): ?BlogImportErrorEnum
    {
        $host = (string) config("database.connections.{$source->connection()}.host");

        if ($host === '') {
            return BlogImportErrorEnum::DumpServer;
        }

        try {
            $this->guard->localAddress($host);

            return null;
        } catch (BlogImportException $exception) {
            return $exception->error;
        }
    }

    public function load(BlogImportSourceEnum $source, string $name, string $path, Closure $progress): void
    {
        $parts = $this->reader->read($path);
        $password = Str::random(32);

        $this->admin($source, function (Connection $connection) use ($name, $password): void {
            $connection->getPdo()->exec("CREATE DATABASE {$this->quoted($name)} CHARACTER SET utf8mb4");
            $this->createUser($connection, $this->loader($name), $password, "ALL PRIVILEGES ON {$this->quoted($name)}.*");
        });

        $this->runClient($source, $name, $password, $parts, $progress);

        $this->admin($source, fn (Connection $connection) => $this->dropUser($connection, $this->loader($name)));
    }

    public function prefix(BlogImportSourceEnum $source, string $name): ?string
    {
        $tables = $this->admin($source, fn (Connection $connection): array => array_column(
            $connection->select('SELECT table_name AS name FROM information_schema.tables WHERE table_schema = ?', [$name]),
            'name',
        ));

        // A network of WordPress sites has `wp_` and `wp_2_`. The shortest one is the main site.
        return collect($tables)
            ->filter(fn (string $table): bool => preg_match("/^[A-Za-z0-9_]*{$source->markerTable()}$/D", $table) === 1)
            ->map(fn (string $table): string => Str::beforeLast($table, $source->markerTable()))
            ->sortBy(fn (string $prefix): int => strlen($prefix))
            ->first();
    }

    public function createLogin(BlogImportSourceEnum $source, string $name): string
    {
        $password = Str::random(32);
        $this->admin($source, fn (Connection $connection) => $this->createUser($connection, $name, $password, "SELECT ON {$this->quoted($name)}.*"));

        return $password;
    }

    public function drop(BlogImportSourceEnum $source, string $name): void
    {
        $this->admin($source, function (Connection $connection) use ($name): void {
            $this->dropUser($connection, $this->loader($name));
            $this->dropUser($connection, $name);
            $connection->getPdo()->exec("DROP DATABASE IF EXISTS {$this->quoted($name)}");
        });
    }

    /**
     * Feeds the dump to the client. The client can work for minutes after the last part, for example on indexes, so the
     * loop calls the progress also without new data.
     *
     * @param  iterable<int, string>&\Iterator  $parts
     * @param  Closure(int): void  $progress
     */
    private function runClient(BlogImportSourceEnum $source, string $name, string $password, \Iterator $parts, Closure $progress): void
    {
        $server = config("database.connections.{$source->connection()}");
        $process = proc_open(
            [
                'mariadb', '--no-defaults', '--sandbox', '--force', '--batch', '--local-infile=0', '--skip-ssl-verify-server-cert',
                '--max-allowed-packet=1G', '--default-character-set=utf8mb4', '--init-command=SET SESSION foreign_key_checks=0',
                '--host='.$this->guard->localAddress((string) $server['host']), '--port='.$server['port'], '--user='.$this->loader($name), $name,
            ],
            [['pipe', 'r'], ['file', '/dev/null', 'w'], ['pipe', 'w']],
            $pipes,
            env_vars: ['MYSQL_PWD' => $password, 'PATH' => (string) getenv('PATH')],
        );

        if ($process === false) {
            throw new BlogImportException(BlogImportErrorEnum::DumpServer);
        }

        [0 => $input, 2 => $output] = $pipes;
        stream_set_blocking($input, false);
        stream_set_blocking($output, false);

        $errors = new DumpErrors;
        $isFeeding = true;
        $buffer = '';
        $percent = 0;
        $reportedAt = 0.0;

        try {
            while (($status = proc_get_status($process))['running']) {
                $read = feof($output) ? [] : [$output];
                $write = $isFeeding ? [$input] : [];
                $except = [];

                if ($read === [] && $write === []) {
                    usleep(100_000);
                } elseif (stream_select($read, $write, $except, 0, 200_000) === false) {
                    throw new BlogImportException(BlogImportErrorEnum::Unexpected);
                }

                if ($read !== []) {
                    $errors->add((string) fread($output, 65536));
                }

                if ($write !== []) {
                    if ($buffer === '' && $parts->valid()) {
                        $buffer = $parts->current();
                        $percent = $parts->key();
                        $parts->next();
                    }

                    // The client can stop at any moment, and then the write fails. Its exit code tells the reason.
                    $written = $buffer === '' ? false : @fwrite($input, $buffer);

                    if ($written === false) {
                        fclose($input);
                        $isFeeding = false;
                    } else {
                        $buffer = substr($buffer, $written);
                    }
                }

                if (microtime(true) - $reportedAt >= 1) {
                    $progress(min(99, $percent));
                    $reportedAt = microtime(true);
                }
            }

            $errors->add((string) stream_get_contents($output));
            $errors->finish();

            if ($status['exitcode'] !== 0 || $buffer !== '' || $parts->valid()) {
                Log::channel('blog')->warning('Blog import: the database client stopped.', ['exit_code' => $status['exitcode']]);

                throw new BlogImportException(BlogImportErrorEnum::DumpFailed);
            }
        } finally {
            if (proc_get_status($process)['running']) {
                proc_terminate($process, 9);
            }

            if ($isFeeding) {
                fclose($input);
            }

            fclose($output);

            proc_close($process);
        }
    }

    private function createUser(Connection $connection, string $user, string $password, string $grant): void
    {
        $account = $this->account($user);
        $connection->getPdo()->exec("CREATE USER {$account} IDENTIFIED BY {$connection->getPdo()->quote($password)}");
        $connection->getPdo()->exec("GRANT {$grant} TO {$account}");
    }

    /**
     * Also stops the open queries of the login. A stopped load can leave one that blocks the drop of the database.
     */
    private function dropUser(Connection $connection, string $user): void
    {
        $connection->getPdo()->exec("DROP USER IF EXISTS {$this->account($user)}");

        foreach ($connection->select('SELECT id FROM information_schema.processlist WHERE user = ?', [$user]) as $process) {
            try {
                $connection->getPdo()->exec('KILL '.(int) $process->id);
            } catch (PDOException) {
                // It ended before the command.
            }
        }
    }

    private function loader(string $name): string
    {
        return $name.'_load';
    }

    private function account(string $user): string
    {
        return $this->quoted($user)."@'%'";
    }

    /**
     * Names cannot be bound as parameters.
     */
    private function quoted(string $name): string
    {
        return preg_match('/^[a-z0-9_]{1,60}$/D', $name) === 1 ? "`{$name}`" : throw new InvalidArgumentException('Invalid name of a dump.');
    }

    /**
     * Runs statements with the login that manages the server, and closes the connection after that.
     *
     * @template TResult
     *
     * @param  Closure(Connection): TResult  $callback
     * @return TResult
     */
    private function admin(BlogImportSourceEnum $source, Closure $callback): mixed
    {
        try {
            $connection = DB::connection($source->connection());
            // Telescope records each query, and some hold a password.
            $connection->unsetEventDispatcher();

            return $callback($connection);
        } catch (PDOException $exception) {
            // The message can hold the statement with the password.
            Log::channel('blog')->error('Blog import: the server for dumps failed.', ['code' => $exception->errorInfo[1] ?? $exception->getCode()]);

            throw new BlogImportException(BlogImportErrorEnum::DumpServer);
        } finally {
            DB::purge($source->connection());
        }
    }
}
