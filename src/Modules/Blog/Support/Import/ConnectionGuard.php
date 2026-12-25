<?php

namespace Tagler\Modules\Blog\Support\Import;

use Closure;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDO;
use PDOException;
use Symfony\Component\HttpFoundation\IpUtils;
use Tagler\Modules\Blog\Enums\BlogImportDriverEnum;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Exceptions\BlogImportException;

/**
 * Opens the database of the old site for reading. Only loopback and private addresses are accepted, and the
 * connection uses the checked address, so a second DNS answer cannot change the target.
 */
class ConnectionGuard
{
    /** Link-local addresses are left out on purpose, because cloud metadata services use them. */
    private const array LOCAL_RANGES = ['127.0.0.0/8', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', '::1/128', 'fc00::/7'];

    /**
     * Runs the callback with a read-only connection and closes it after that, because Octane and queue workers live
     * long.
     *
     * @template TResult
     *
     * @param  Closure(Connection): TResult  $callback
     * @return TResult
     */
    public function read(ConnectionSettings $settings, Closure $callback): mixed
    {
        $name = 'blog-import-source';
        $config = ['name' => $name, ...$this->config($settings)];

        try {
            /** @var Connection $connection */
            $connection = DB::build($config);
            $this->makeReadOnly($connection, $settings->driver);

            return $callback($connection);
        } catch (PDOException $exception) {
            // The message names the host and the user, never the password. The user sees only the error code.
            Log::channel('blog')->warning('Blog import: the old database failed.', ['error' => $exception->getMessage()]);

            throw new BlogImportException(BlogImportErrorEnum::ConnectionFailed);
        } finally {
            DB::purge($name);
        }
    }

    /**
     * The checked address of a host.
     *
     * @throws BlogImportException when the host is unknown or not local
     */
    public function localAddress(string $host): string
    {
        $host = trim($host, '[]');
        $addresses = filter_var($host, FILTER_VALIDATE_IP) !== false ? [$host] : (gethostbynamel($host) ?: []);

        if ($addresses === []) {
            throw new BlogImportException(BlogImportErrorEnum::HostNotFound);
        }

        foreach ($addresses as $address) {
            if (! IpUtils::checkIp($address, self::LOCAL_RANGES)) {
                throw new BlogImportException(BlogImportErrorEnum::HostNotLocal);
            }
        }

        return $addresses[0];
    }

    /**
     * @return array<string, mixed>
     */
    private function config(ConnectionSettings $settings): array
    {
        if ($settings->driver === BlogImportDriverEnum::Sqlite) {
            return ['driver' => 'sqlite', 'database' => $this->sqliteFile($settings->database), 'prefix' => $settings->prefix];
        }

        $isMySql = $settings->driver === BlogImportDriverEnum::MySql;

        return [
            'driver' => $settings->driver->value,
            'host' => $this->localAddress($settings->host),
            'port' => $settings->port ?? ($isMySql ? 3306 : 5432),
            'database' => $settings->database,
            'username' => $settings->username,
            'password' => $settings->password,
            'charset' => $isMySql ? 'utf8mb4' : 'utf8',
            'prefix' => $settings->prefix,
            'search_path' => 'public',
            'strict' => false,
            'options' => [PDO::ATTR_TIMEOUT => 5],
        ];
    }

    /**
     * The file must be directly in the import folder.
     */
    private function sqliteFile(string $name): string
    {
        $folder = realpath((string) config('modules.blog.import.sqlite_path'));
        $file = $folder === false ? false : realpath($folder.'/'.$name);

        if ($file === false || dirname($file) !== $folder || ! is_file($file)) {
            throw new BlogImportException(BlogImportErrorEnum::FileNotFound);
        }

        return $file;
    }

    private function makeReadOnly(Connection $connection, BlogImportDriverEnum $driver): void
    {
        $connection->statement(match ($driver) {
            BlogImportDriverEnum::MySql => 'SET SESSION TRANSACTION READ ONLY',
            BlogImportDriverEnum::PostgreSql => 'SET default_transaction_read_only = on',
            BlogImportDriverEnum::Sqlite => 'PRAGMA query_only = 1',
        });
    }
}
