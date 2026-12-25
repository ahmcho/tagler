<?php

use Illuminate\Support\Facades\File;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Exceptions\BlogImportException;
use Tagler\Modules\Blog\Support\Import\DumpErrors;
use Tagler\Modules\Blog\Support\Import\DumpReader;

beforeEach(function (): void {
    $this->folder = sys_get_temp_dir().'/blog-dump-'.uniqid();
    File::ensureDirectoryExists($this->folder);
});

afterEach(fn () => File::deleteDirectory($this->folder));

function dumpFile(string $content): string
{
    File::put($path = test()->folder.'/upload', $content);

    return $path;
}

/**
 * @param  array<string, string>  $files
 */
function dumpZip(array $files): string
{
    $zip = new ZipArchive;
    $zip->open($path = test()->folder.'/upload', ZipArchive::CREATE);

    foreach ($files as $name => $content) {
        $zip->addFromString($name, $content);
    }

    $zip->close();

    return $path;
}

function readDump(string $path): string
{
    return implode('', iterator_to_array((new DumpReader)->read($path), false));
}

function dumpError(Closure $callback): ?BlogImportErrorEnum
{
    try {
        $callback();
    } catch (BlogImportException $exception) {
        return $exception->error;
    }

    return null;
}

describe('the reader', function (): void {
    test('it gives the SQL of each file type without a change', function (Closure $path): void {
        $sql = "USE `x`;\nINSERT INTO a VALUES ('".str_repeat("line\nUSE y;\n", 20000)."');\n";

        expect(readDump($path($sql)))->toBe($sql);
    })->with([
        'plain' => [fn (string $sql): string => dumpFile($sql)],
        'gzip' => [fn (string $sql): string => dumpFile((string) gzencode($sql))],
        'zip' => [fn (string $sql): string => dumpZip(['backup/Site.SQL' => $sql, 'readme.txt' => 'x', '__MACOSX/backup/Site.SQL' => 'x'])],
    ]);

    test('it refuses a file that is not one complete dump', function (Closure $path): void {
        expect(dumpError(fn () => readDump($path())))->toBe(BlogImportErrorEnum::DumpInvalid);
    })->with([
        'missing' => [fn (): string => '/missing'],
        'empty' => [fn (): string => dumpFile(" \n")],
        'binary' => [fn (): string => dumpFile("SQLite format 3\0data")],
        'cut gzip' => [fn (): string => dumpFile(substr((string) gzencode(random_bytes(200000)), 0, 100000))],
        'cut zip' => [fn (): string => dumpFile("PK\x03\x04 broken")],
        'zip without SQL' => [fn (): string => dumpZip(['a.txt' => 'x'])],
        'zip with two dumps' => [fn (): string => dumpZip(['a.sql' => 'x', 'b.sql' => 'x'])],
    ]);

    test('it stops at the size limit, also for a small file that unpacks to a large one', function (): void {
        config(['modules.blog.import.dump.max_unpacked_megabytes' => 1]);

        expect(dumpError(fn () => readDump(dumpFile((string) gzencode(str_repeat('a', 1024 * 1024 + 1))))))->toBe(BlogImportErrorEnum::DumpTooLarge);
    });
});

describe('the errors of the client', function (): void {
    test('the refused statements of a normal dump do not stop the load', function (): void {
        $output = "--------------\nCREATE DATABASE `old`\n--------------\n\n"
            ."ERROR 1044 (42000) at line 22: Access denied for user 'a'@'%' to database 'old'\n"
            ."ERROR 1044 (42000) at line 24: Access denied for user 'a'@'%' to database 'old'\n"
            ."ERROR 1227 (42000) at line 60: Access denied; you need the SET USER privilege\n"
            ."ERROR 1193 (HY000) at line 70: Unknown system variable 'GTID_PURGED'";
        $errors = new DumpErrors;

        // The output arrives in parts of any size.
        array_map($errors->add(...), str_split($output, 7));
        $errors->finish();
    })->throwsNoExceptions();

    test('other errors stop it', function (string $output, BlogImportErrorEnum $error): void {
        expect(dumpError(function () use ($output): void {
            $errors = new DumpErrors;
            $errors->add($output);
            $errors->finish();
        }))->toBe($error);
    })->with([
        'syntax' => ['ERROR 1064 (42000) at line 1: You have an error in your SQL syntax', BlogImportErrorEnum::DumpFailed],
        'shell command' => ['ERROR at line 1: Not allowed in the sandbox mode', BlogImportErrorEnum::DumpFailed],
        'two databases' => ["ERROR 1044 (42000) at line 1: Access denied for user 'a'@'%' to database 'one'\nERROR 1044 (42000) at line 2: Access denied for user 'a'@'%' to database 'two'\n", BlogImportErrorEnum::DumpInvalid],
    ]);
});
