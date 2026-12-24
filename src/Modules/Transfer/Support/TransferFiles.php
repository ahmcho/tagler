<?php

namespace Tagler\Modules\Transfer\Support;

use Tagler\Modules\Media\Enums\MediaVisibilityEnum;
use Tagler\Modules\Media\Services\MediaStorageService;
use Tagler\Modules\Settings\Enums\InputValueTypeEnum;
use Tagler\Modules\Transfer\Enums\TransferErrorEnum;
use Tagler\Modules\Transfer\Enums\TransferTableEnum;
use Tagler\Modules\Transfer\Exceptions\TransferException;

/**
 * The stored files that a row points to. The import copies only these files, so an entry that no row names is ignored.
 *
 * @phpstan-type StoredFile array{entry: string, disk: string, path: string}
 */
class TransferFiles
{
    public function __construct(private readonly MediaStorageService $storage) {}

    /**
     * The disk always comes from the visibility on this server. Two servers can use other disks.
     *
     * @param  array<string, mixed>  $row
     * @return list<StoredFile>
     *
     * @throws TransferException
     */
    public function of(TransferTableEnum $table, array $row): array
    {
        $visibility = $table === TransferTableEnum::Media
            ? MediaVisibilityEnum::tryFrom((string) ($row['visibility'] ?? '')) ?? throw new TransferException(TransferErrorEnum::InvalidData, 'media visibility')
            : MediaVisibilityEnum::Public;

        return array_map(fn (string $path): array => [
            'entry' => "files/{$visibility->value}/{$path}",
            'disk' => $this->storage->diskFor($visibility),
            'path' => $path,
        ], $this->paths($table, $row));
    }

    /**
     * Refuses a path outside the folders of the CMS, and a file type that this server does not accept as an upload.
     * The public disk is open to the web server, so a script must never get there.
     *
     * @throws TransferException
     */
    public function assertSafe(string $path): void
    {
        $extensions = [...array_values(config('modules.media.allowed_mime_types', [])), ...(config('modules.media.allow_svg') ? ['svg'] : [])];

        if (preg_match('#^(?:'.preg_quote((string) config('modules.media.path_prefix'), '#').'|settings)(?:/[A-Za-z0-9_-]+)+\.([a-z0-9]+)$#D', $path, $matches) !== 1
            || ! in_array($matches[1], $extensions, true)) {
            throw new TransferException(TransferErrorEnum::UnsafeFile, $path);
        }
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<string>
     */
    private function paths(TransferTableEnum $table, array $row): array
    {
        if ($table === TransferTableEnum::Media) {
            $metadata = json_decode((string) $row['metadata'], true);

            return [(string) $row['path'], ...array_map(strval(...), array_column((array) ($metadata['conversions'] ?? []), 'path'))];
        }

        // A value that starts with "/" is a file of the application itself.
        $isUploadedSetting = $table === TransferTableEnum::Settings
            && (int) $row['type'] === InputValueTypeEnum::File->value
            && ! in_array($row['value'], [null, ''], true)
            && ! str_starts_with((string) $row['value'], '/');

        return $isUploadedSetting ? [(string) $row['value']] : [];
    }
}
