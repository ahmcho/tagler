<?php

namespace Tagler\Modules\Blog\Support\Import;

use Illuminate\Support\Facades\Log;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Exceptions\BlogImportException;

/**
 * Decides which errors of the database client stop a load. The login can only use its own database, so the server
 * refuses some statements of a normal dump. These do not matter for the blog. Each other error stops the load.
 *
 * The client repeats a failed statement, which can hold emails and password hashes. Only the code goes to the log.
 */
class DumpErrors
{
    /** `CREATE DATABASE` and `USE`. The client stays in the database of the load. */
    private const int DATABASE_REFUSED = 1044;

    /** 1227: a view, trigger or global setting that needs more rights. 1193: a setting that only MySQL has. */
    private const array EXPECTED = [1227, 1193];

    private string $rest = '';

    /** @var array<string, true> */
    private array $databases = [];

    /**
     * @throws BlogImportException
     */
    public function add(string $output): void
    {
        $lines = explode("\n", $this->rest.$output);
        // A very long statement is not an error line, so its start is enough.
        $this->rest = substr((string) array_pop($lines), 0, 1000);

        foreach ($lines as $line) {
            $this->check($line);
        }
    }

    /**
     * @throws BlogImportException
     */
    public function finish(): void
    {
        $this->check($this->rest);
        $this->rest = '';
    }

    private function check(string $line): void
    {
        if (preg_match('/^ERROR(?: (\d+) \(\w+\))?(?: at line \d+)?: (.*)$/', $line, $match) !== 1) {
            return;
        }

        $code = (int) $match[1];

        if ($code === self::DATABASE_REFUSED && preg_match("/to database '(.*)'$/", $match[2], $name) === 1) {
            $this->databases[$name[1]] = true;

            // The tables of two databases would mix.
            if (count($this->databases) > 1) {
                throw new BlogImportException(BlogImportErrorEnum::DumpInvalid);
            }

            return;
        }

        if (! in_array($code, self::EXPECTED, true)) {
            Log::channel('blog')->warning('Blog import: a statement of the dump failed.', ['code' => $code]);

            throw new BlogImportException(BlogImportErrorEnum::DumpFailed);
        }
    }
}
