<?php

namespace Tests\Support;

use Closure;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;
use Tagler\Modules\Blog\Exceptions\BlogImportException;
use Tagler\Modules\Blog\Services\Contracts\BlogDumpServerContract;

/**
 * A server for dumps without a database. It remembers which dumps exist.
 */
class FakeDumpServer implements BlogDumpServerContract
{
    /** @var list<string> */
    public array $names = [];

    public ?BlogImportErrorEnum $unavailable = null;

    public ?BlogImportErrorEnum $loadError = null;

    public ?BlogImportErrorEnum $dropError = null;

    public ?string $prefix = '';

    /** Runs in the middle of a load. */
    public ?Closure $whileLoading = null;

    public function unavailableReason(BlogImportSourceEnum $source): ?BlogImportErrorEnum
    {
        return $this->unavailable;
    }

    public function load(BlogImportSourceEnum $source, string $name, string $path, Closure $progress): void
    {
        $this->names[] = $name;
        $this->whileLoading?->call($this);
        $progress(50);

        if ($this->loadError !== null) {
            throw new BlogImportException($this->loadError);
        }
    }

    public function prefix(BlogImportSourceEnum $source, string $name): ?string
    {
        return $this->prefix;
    }

    public function createLogin(BlogImportSourceEnum $source, string $name): string
    {
        return 'dump-secret';
    }

    public function drop(BlogImportSourceEnum $source, string $name): void
    {
        if ($this->dropError !== null) {
            throw new BlogImportException($this->dropError);
        }

        $this->names = array_values(array_diff($this->names, [$name]));
    }
}
