<?php

namespace Tagler\Modules\Transfer\Services;

use Closure;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tagler\Modules\Settings\Enums\SettingKeyEnum;
use Tagler\Modules\Transfer\Enums\TransferDocumentEnum;
use Tagler\Modules\Transfer\Enums\TransferStepEnum;
use Tagler\Modules\Transfer\Enums\TransferTableEnum;
use Tagler\Modules\Transfer\Repositories\Contracts\TransferRepositoryContract;
use Tagler\Modules\Transfer\Support\TransferFiles;
use Tagler\Modules\Transfer\Support\TransferZip;
use ZipArchive;
use ZipStream\CompressionMethod;
use ZipStream\ZipStream;

/**
 * Writes the content of the CMS to a zip: one JSON file for each table, and the stored files. `ZipStream` writes each
 * entry at once, so the progress is real and a large library needs little memory.
 */
class TransferExporter
{
    public function __construct(
        private readonly TransferRepositoryContract $repository,
        private readonly TransferFiles $files,
    ) {}

    /**
     * @param  Closure(TransferStepEnum, int, int): void  $progress
     * @return array{tables: array<string, int>, files: int, missing_files: int, bytes: int}
     */
    public function export(string $path, Closure $progress): array
    {
        File::ensureDirectoryExists(dirname($path));
        // The zip gets its name only when it is complete.
        $partial = $path.'.part';

        try {
            $summary = $this->write($partial, $progress);
            File::move($partial, $path);
        } finally {
            File::delete($partial);
        }

        return [...$summary, 'bytes' => File::size($path)];
    }

    /**
     * @param  Closure(TransferStepEnum, int, int): void  $progress
     * @return array{tables: array<string, int>, files: int, missing_files: int}
     */
    private function write(string $path, Closure $progress): array
    {
        $output = fopen($path, 'wb') ?: throw new RuntimeException("Could not write [{$path}].");
        $zip = new ZipStream(outputStream: $output, sendHttpHeaders: false);

        try {
            [$tables, $files] = $this->repository->snapshot(fn (): array => $this->writeData($zip, $progress));
            $missing = $this->writeFiles($zip, $files, $progress);

            $summary = ['tables' => $tables, 'files' => count($files) - $missing, 'missing_files' => $missing];
            $progress(TransferStepEnum::Finishing, 0, 0);
            $zip->addFile(TransferZip::entryName(TransferDocumentEnum::Manifest), json_encode([
                'format' => TransferZip::FORMAT,
                'created_at' => now()->toIso8601String(),
                'app_name' => setting()->string(SettingKeyEnum::AppName),
                'source_url' => rtrim((string) config('app.url'), '/'),
                'migrations' => $this->repository->migrations(),
                ...$summary,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
            $zip->finish();
        } finally {
            fclose($output);
        }

        $this->verify($path, count($tables) + $summary['files'] + count(TransferDocumentEnum::cases()));

        return $summary;
    }

    /**
     * @param  Closure(TransferStepEnum, int, int): void  $progress
     * @return array{array<string, int>, list<array{entry: string, disk: string, path: string}>} the row counts and the files to add
     */
    private function writeData(ZipStream $zip, Closure $progress): array
    {
        $tables = TransferTableEnum::cases();
        $counts = [];
        $files = [];

        foreach ($tables as $index => $table) {
            $progress(TransferStepEnum::Data, $index, count($tables));

            $counts[$table->value] = $this->writeRows($zip, $table, (function () use ($table, &$files) {
                foreach ($this->repository->rows($table) as $row) {
                    foreach ($this->files->of($table, $row) as $file) {
                        // The file is on the disk that the row names. The import calculates its own disk.
                        $files[] = [...$file, 'disk' => (string) ($row['disk'] ?? $file['disk'])];
                    }

                    yield $row;
                }
            })());
        }

        $this->writeRows($zip, TransferDocumentEnum::Users, $this->repository->referencedUsers());
        $this->writeRows($zip, TransferDocumentEnum::Roles, $this->repository->roles());
        $progress(TransferStepEnum::Data, count($tables), count($tables));

        return [$counts, $files];
    }

    /**
     * Writes a JSON list with one row on each line, so the import can read it row by row.
     *
     * @param  iterable<array<string, mixed>>  $rows
     */
    private function writeRows(ZipStream $zip, TransferTableEnum|TransferDocumentEnum $file, iterable $rows): int
    {
        $stream = tmpfile() ?: throw new RuntimeException('Could not create a temporary file.');
        $count = 0;
        fwrite($stream, '[');

        foreach ($rows as $row) {
            fwrite($stream, ($count++ === 0 ? "\n" : ",\n").json_encode($row, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        }

        fwrite($stream, "\n]\n");
        rewind($stream);
        $zip->addFileFromStream(TransferZip::entryName($file), $stream);
        fclose($stream);

        return $count;
    }

    /**
     * @param  list<array{entry: string, disk: string, path: string}>  $files
     * @param  Closure(TransferStepEnum, int, int): void  $progress
     * @return int the files that are not on the disk
     */
    private function writeFiles(ZipStream $zip, array $files, Closure $progress): int
    {
        $missing = 0;
        $progress(TransferStepEnum::Files, 0, count($files));

        foreach ($files as $index => $file) {
            $stream = Storage::disk($file['disk'])->readStream($file['path']);

            if ($stream === null) {
                $missing++;
                Log::channel('transfer')->warning('Export: a file is missing.', $file);
            } else {
                // Images and videos are compressed already.
                $zip->addFileFromStream($file['entry'], $stream, compressionMethod: CompressionMethod::STORE);
                fclose($stream);
            }

            $progress(TransferStepEnum::Files, $index + 1, count($files));
        }

        return $missing;
    }

    /**
     * A full disk can cut the zip without an error.
     */
    private function verify(string $path, int $entries): void
    {
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::RDONLY) !== true || $zip->numFiles !== $entries) {
            throw new RuntimeException('The zip is not complete.');
        }

        $zip->close();
    }
}
