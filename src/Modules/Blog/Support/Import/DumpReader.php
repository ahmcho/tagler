<?php

namespace Tagler\Modules\Blog\Support\Import;

use Closure;
use ErrorException;
use Generator;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Exceptions\BlogImportException;
use ZipArchive;

/**
 * Reads an uploaded dump in small parts: plain SQL, gzip, or a zip with one SQL file. The first bytes decide the type,
 * because the name comes from the browser. It does not change the SQL.
 */
class DumpReader
{
    private const int CHUNK_BYTES = 65536;

    /**
     * @return Generator<int, string> the parts of the SQL. The key is the read part of the dump in percent.
     *
     * @throws BlogImportException
     */
    public function read(string $path): Generator
    {
        $start = is_file($path) ? (string) file_get_contents($path, length: 8192) : '';

        return match (true) {
            str_starts_with($start, "\x1f\x8b") => $this->gzip($path),
            str_starts_with($start, "PK\x03\x04") => $this->zip($path),
            trim($start) === '' || str_contains($start, "\0") => throw new BlogImportException(BlogImportErrorEnum::DumpInvalid),
            default => $this->plain($path),
        };
    }

    /**
     * @return Generator<int, string>
     */
    private function plain(string $path): Generator
    {
        $file = $this->open(fn () => fopen($path, 'rb'));

        yield from $this->parts($file, (int) filesize($path));
    }

    /**
     * @return Generator<int, string>
     */
    private function gzip(string $path): Generator
    {
        // The last four bytes hold the unpacked size, modulo 4 GB.
        $size = (int) (unpack('V', (string) file_get_contents($path, offset: max(0, (int) filesize($path) - 4)))[1] ?? 0);
        $file = $this->open(fn () => gzopen($path, 'rb'));
        $bytes = yield from $this->parts($file, $size);

        // PHP reads a broken file without an error, and half of a dump must not look complete.
        if ($bytes % 2 ** 32 !== $size) {
            throw new BlogImportException(BlogImportErrorEnum::DumpInvalid);
        }
    }

    /**
     * @return Generator<int, string>
     */
    private function zip(string $path): Generator
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new BlogImportException(BlogImportErrorEnum::DumpInvalid);
        }

        try {
            $entries = [];

            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);

                // macOS adds a hidden copy of each file.
                if ($entry !== false && str_ends_with(strtolower($entry['name']), '.sql') && ! str_starts_with($entry['name'], '__MACOSX/')) {
                    $entries[] = $entry;
                }
            }

            if (count($entries) !== 1) {
                throw new BlogImportException(BlogImportErrorEnum::DumpInvalid);
            }

            $file = $this->open(fn () => $zip->getStreamIndex($entries[0]['index']));
            $bytes = yield from $this->parts($file, $entries[0]['size']);

            if ($bytes !== $entries[0]['size']) {
                throw new BlogImportException(BlogImportErrorEnum::DumpInvalid);
            }
        } finally {
            $zip->close();
        }
    }

    /**
     * @param  resource  $file
     * @return Generator<int, string, mixed, int> returns the number of bytes
     */
    private function parts($file, int $size): Generator
    {
        $limit = (int) config('modules.blog.import.dump.max_unpacked_megabytes') * 1024 * 1024;
        $bytes = 0;

        try {
            while (! feof($file)) {
                try {
                    $part = fread($file, self::CHUNK_BYTES);
                } catch (ErrorException) {
                    $part = false;
                }

                if ($part === false) {
                    throw new BlogImportException(BlogImportErrorEnum::DumpInvalid);
                }

                $bytes += strlen($part);

                if ($bytes > $limit) {
                    throw new BlogImportException(BlogImportErrorEnum::DumpTooLarge);
                }

                if ($part !== '') {
                    yield min(100, intdiv($bytes * 100, max(1, $size))) => $part;
                }
            }
        } finally {
            fclose($file);
        }

        return $bytes;
    }

    /**
     * @param  Closure(): (resource|false)  $open
     * @return resource
     */
    private function open(Closure $open)
    {
        try {
            $file = $open();
        } catch (ErrorException) {
            $file = false;
        }

        return $file === false ? throw new BlogImportException(BlogImportErrorEnum::DumpInvalid) : $file;
    }
}
