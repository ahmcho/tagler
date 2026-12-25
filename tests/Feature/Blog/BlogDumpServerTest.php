<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Exceptions\BlogImportCancelledException;
use Tagler\Modules\Blog\Exceptions\BlogImportException;
use Tagler\Modules\Blog\Services\BlogDumpServer;

/*
 * These tests use the real server for dumps. They run only where it is reachable, for example in Docker.
 */
beforeEach(function (): void {
    $this->server = app(BlogDumpServer::class);
    $this->names = [];

    if ($this->server->unavailableReason(BlogImportSourceEnum::October) !== null) {
        $this->markTestSkipped('The server for dumps is not reachable.');
    }

    $this->path = (string) tempnam(sys_get_temp_dir(), 'dump');
});

afterEach(function (): void {
    foreach ($this->names as $name) {
        $this->server->drop(BlogImportSourceEnum::October, $name);
    }

    File::delete($this->path ?? '');
});

/**
 * Loads the SQL into a new database and returns its name.
 */
function loadSql(string $sql, ?Closure $progress = null): string
{
    File::put(test()->path, $sql);
    $name = 'october_test_'.Str::lower(Str::random(8));
    test()->names = [...test()->names, $name];
    test()->server->load(BlogImportSourceEnum::October, $name, test()->path, $progress ?? fn () => null);

    return $name;
}

/**
 * Runs a query with the login that the user gets.
 *
 * @return list<stdClass>
 */
function queryDump(string $name, string $password, string $sql): array
{
    $connection = DB::build([...config('database.connections.october_connection'), 'name' => 'dump-test', 'database' => $name, 'username' => $name, 'password' => $password]);

    try {
        return $connection->select($sql);
    } finally {
        DB::purge('dump-test');
    }
}

function databaseExists(string $name): bool
{
    return DB::connection('october_connection')->select('SELECT 1 FROM information_schema.schemata WHERE schema_name = ?', [$name]) !== [];
}

test('it loads a dump with statements that need more rights and does not change the posts', function (): void {
    $body = "first\nUSE other;\nCREATE DATABASE hack;\nDEFINER=`a`@`b`\n\\! touch /tmp/pwned";
    $name = loadSql(implode("\n", [
        '/*M!999999\- enable the sandbox mode */ ',
        'CREATE DATABASE IF NOT EXISTS `live` DEFAULT CHARACTER SET utf8mb4;',
        'USE `live`;',
        'CREATE TABLE `my_rainlab_blog_posts` (id int, body text) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;',
        'INSERT INTO `my_rainlab_blog_posts` VALUES (1, '.DB::connection('october_connection')->getPdo()->quote($body).');',
        'CREATE DEFINER=`root`@`localhost` VIEW v AS SELECT 1;',
        'CREATE TABLE after_view (id int);',
    ]));
    $password = $this->server->createLogin(BlogImportSourceEnum::October, $name);

    expect($this->server->prefix(BlogImportSourceEnum::October, $name))->toBe('my_')
        ->and(queryDump($name, $password, 'SELECT body FROM my_rainlab_blog_posts')[0]->body)->toBe($body)
        ->and(array_column(queryDump($name, $password, 'SELECT table_name AS name FROM information_schema.tables WHERE table_schema = database()'), 'name'))
        ->toEqualCanonicalizing(['my_rainlab_blog_posts', 'after_view'])
        ->and(fn () => queryDump($name, $password, 'DELETE FROM my_rainlab_blog_posts'))->toThrow(PDOException::class)
        ->and(fn () => queryDump($name, $password, 'SELECT * FROM mysql.user'))->toThrow(PDOException::class);

    $this->server->drop(BlogImportSourceEnum::October, $name);

    expect(databaseExists($name))->toBeFalse()
        ->and(fn () => queryDump($name, $password, 'SELECT 1'))->toThrow(PDOException::class);
});

test('it refuses a dump that is broken, dangerous or from two databases', function (string $sql, BlogImportErrorEnum $error): void {
    $marker = sys_get_temp_dir().'/dump-pwned-'.uniqid();

    expect(fn () => loadSql(str_replace('MARKER', $marker, $sql)))->toThrow(fn (BlogImportException $exception) => expect($exception->error)->toBe($error))
        ->and($marker)->not->toBeFile();
})->with([
    'syntax' => ['CREATE TABEL a (id int);', BlogImportErrorEnum::DumpFailed],
    'shell command' => ["\\! touch MARKER\nSELECT 1;", BlogImportErrorEnum::DumpFailed],
    'system command' => ["system touch MARKER\nSELECT 1;", BlogImportErrorEnum::DumpFailed],
    'two databases' => ["CREATE DATABASE one;\nUSE one;\nCREATE DATABASE two;\nUSE two;", BlogImportErrorEnum::DumpInvalid],
]);

test('the progress continues without new data, and a cancel stops an open query', function (): void {
    $calls = 0;
    $started = microtime(true);

    expect(function () use (&$calls): void {
        loadSql("SELECT SLEEP(60);\n", function () use (&$calls): void {
            if (++$calls === 3) {
                throw new BlogImportCancelledException;
            }
        });
    })->toThrow(BlogImportCancelledException::class);

    $this->server->drop(BlogImportSourceEnum::October, $this->names[0]);

    expect($calls)->toBe(3)->and(microtime(true) - $started)->toBeLessThan(20)->and(databaseExists($this->names[0]))->toBeFalse();
});
