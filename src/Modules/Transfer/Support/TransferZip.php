<?php

namespace Tagler\Modules\Transfer\Support;

use Generator;
use Illuminate\Support\Arr;
use JsonException;
use Tagler\Modules\Transfer\Enums\TransferDocumentEnum;
use Tagler\Modules\Transfer\Enums\TransferErrorEnum;
use Tagler\Modules\Transfer\Enums\TransferTableEnum;
use Tagler\Modules\Transfer\Exceptions\TransferException;
use ZipArchive;

/**
 * Reads the zip of an export. It never unpacks the zip to a folder: it opens only the entries whose names the code
 * knows, one at a time, so an entry cannot choose where it is written.
 *
 * @phpstan-type Manifest array{format: int, created_at: string, app_name: string, source_url: string, migrations: list<string>, tables: array<string, int>, files: int, missing_files: int}
 */
class TransferZip
{
    /** Increase this when an older version can no longer read the zip. */
    public const int FORMAT = 1;

    /** @var Manifest|null */
    private ?array $manifest = null;

    private function __construct(private readonly ZipArchive $zip) {}

    /**
     * @throws TransferException
     */
    public static function open(string $path): self
    {
        $zip = new ZipArchive;

        if (! is_file($path) || $zip->open($path, ZipArchive::RDONLY) !== true) {
            throw new TransferException(TransferErrorEnum::InvalidZip);
        }

        return new self($zip);
    }

    /**
     * The name of a JSON file in the zip.
     */
    public static function entryName(TransferTableEnum|TransferDocumentEnum $file): string
    {
        return $file instanceof TransferTableEnum ? "data/{$file->value}.json" : "{$file->value}.json";
    }

    /**
     * @return Manifest
     *
     * @throws TransferException
     */
    public function manifest(): array
    {
        if ($this->manifest !== null) {
            return $this->manifest;
        }

        $manifest = json_decode((string) $this->zip->getFromName(self::entryName(TransferDocumentEnum::Manifest)), true);

        if (! is_array($manifest) || ! is_int($manifest['format'] ?? null)) {
            throw new TransferException(TransferErrorEnum::InvalidZip, 'no manifest');
        }

        if ($manifest['format'] !== self::FORMAT) {
            throw new TransferException(TransferErrorEnum::UnsupportedFormat, (string) $manifest['format']);
        }

        $tables = Arr::only((array) ($manifest['tables'] ?? []), array_column(TransferTableEnum::cases(), 'value'));
        $texts = array_map(fn (string $key): mixed => $manifest[$key] ?? null, ['created_at', 'app_name', 'source_url']);

        if (count(array_filter($tables, is_int(...))) !== count(TransferTableEnum::cases())
            || count(array_filter($texts, is_string(...))) !== count($texts)
            || strtotime($manifest['created_at']) === false
            || ! is_array($manifest['migrations'] ?? null)
            || ! is_int($manifest['files'] ?? null)
            || ! is_int($manifest['missing_files'] ?? null)) {
            throw new TransferException(TransferErrorEnum::InvalidZip, 'incomplete manifest');
        }

        /** @var Manifest $manifest */
        $manifest['tables'] = $tables;

        return $this->manifest = $manifest;
    }

    /**
     * The rows of a JSON file. An export writes one row on each line, so a large table needs little memory.
     *
     * @return Generator<int, array<string, mixed>>
     *
     * @throws TransferException
     */
    public function rows(TransferTableEnum|TransferDocumentEnum $file): Generator
    {
        $name = self::entryName($file);
        $stream = $this->stream($name) ?? throw new TransferException(TransferErrorEnum::InvalidZip, "{$name} is missing");
        $isClosed = false;

        try {
            while (($line = fgets($stream)) !== false) {
                $line = rtrim(trim($line), ',');

                if ($line === '[' || $line === '') {
                    continue;
                }

                if ($line === ']') {
                    $isClosed = true;

                    break;
                }

                $row = json_decode($line, true, flags: JSON_THROW_ON_ERROR);

                if (! is_array($row)) {
                    throw new TransferException(TransferErrorEnum::InvalidData, $name);
                }

                yield $row;
            }
        } catch (JsonException) {
            throw new TransferException(TransferErrorEnum::InvalidData, "{$name} is not valid JSON");
        } finally {
            fclose($stream);
        }

        if (! $isClosed) {
            throw new TransferException(TransferErrorEnum::InvalidData, "{$name} is not complete");
        }
    }

    /**
     * @return array{size: int, crc: int}|null
     */
    public function stat(string $name): ?array
    {
        $stat = $this->zip->statName($name);

        return $stat === false ? null : ['size' => (int) $stat['size'], 'crc' => (int) $stat['crc']];
    }

    /**
     * @return resource|null
     */
    public function stream(string $name)
    {
        return $this->zip->getStream($name) ?: null;
    }
}
