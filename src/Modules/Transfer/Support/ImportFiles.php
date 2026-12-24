<?php

namespace Tagler\Modules\Transfer\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Copies the files of an import to the storage disks before the database changes, and takes the copies back when the
 * import fails. Each change is first written to a journal on the disk, so a later process can also clean up after a
 * worker that died.
 */
class ImportFiles
{
    /**
     * Writes a file. An equal file stays as it is, and another file with the same path is saved first.
     */
    public function put(TransferZip $zip, string $entry, string $disk, string $path): void
    {
        $stat = $zip->stat($entry) ?? throw new RuntimeException("[{$entry}] is not in the zip.");
        $exists = Storage::disk($disk)->exists($path);

        if ($exists && $this->isEqual($disk, $path, $stat)) {
            return;
        }

        $backup = $exists ? $this->backUp($disk, $path) : null;
        File::append($this->path('journal'), json_encode(['disk' => $disk, 'path' => $path, 'backup' => $backup], JSON_THROW_ON_ERROR)."\n");

        $stream = $zip->stream($entry);

        try {
            if ($stream === null || ! Storage::disk($disk)->writeStream($path, $stream)) {
                throw new RuntimeException("Could not write [{$path}] to disk [{$disk}].");
            }
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        if (Storage::disk($disk)->size($path) !== $stat['size']) {
            throw new RuntimeException("[{$path}] is not complete.");
        }
    }

    /**
     * Saves the database transaction of the import. After a worker died, the database can tell if it was committed.
     */
    public function recordTransaction(string $id): void
    {
        File::put($this->path('transaction'), $id);
    }

    public function transaction(): ?string
    {
        $path = $this->path('transaction');

        return is_file($path) ? File::get($path) : null;
    }

    /**
     * The database now points to the new files, so they stay. The journal goes first: without it, a worker that dies
     * during the rest cannot cause a roll back.
     */
    public function keep(): void
    {
        File::delete($this->path('journal'));
        File::deleteDirectory($this->folder());
    }

    /**
     * Takes back the changes of an import that did not commit. It does nothing after `keep()`.
     */
    public function rollBack(): void
    {
        $journal = $this->path('journal');

        foreach (is_file($journal) ? array_reverse(array_filter(explode("\n", File::get($journal)))) : [] as $line) {
            /** @var array{disk: string, path: string, backup: string|null}|null $change */
            $change = json_decode($line, true);

            if ($change === null) {
                continue;
            }

            if ($change['backup'] === null) {
                Storage::disk($change['disk'])->delete($change['path']);

                continue;
            }

            $backup = is_file($change['backup']) ? fopen($change['backup'], 'rb') : false;

            if ($backup !== false) {
                Storage::disk($change['disk'])->writeStream($change['path'], $backup);
                fclose($backup);
            }
        }

        $this->keep();
    }

    /**
     * @param  array{size: int, crc: int}  $stat
     */
    private function isEqual(string $disk, string $path, array $stat): bool
    {
        if (Storage::disk($disk)->size($path) !== $stat['size']) {
            return false;
        }

        $stream = Storage::disk($disk)->readStream($path);

        if ($stream === null) {
            return false;
        }

        $hash = hash_init('crc32b');
        hash_update_stream($hash, $stream);
        fclose($stream);

        return hexdec(hash_final($hash)) === $stat['crc'];
    }

    private function backUp(string $disk, string $path): string
    {
        $backup = $this->path(sha1($disk.':'.$path));
        $stream = Storage::disk($disk)->readStream($path);

        if ($stream === null || File::put($backup, '') === false || file_put_contents($backup, $stream) !== Storage::disk($disk)->size($path)) {
            throw new RuntimeException("Could not save the current [{$path}].");
        }

        fclose($stream);

        return $backup;
    }

    private function path(string $name): string
    {
        File::ensureDirectoryExists($this->folder());

        return $this->folder().'/'.$name;
    }

    private function folder(): string
    {
        return config('modules.transfer.path').'/import';
    }
}
