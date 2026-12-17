<?php

namespace Tagler\Modules\Media\Support\Zip;

use ZipStream\ZipStream;

/**
 * Writes entries to a zip that streams to the HTTP output. It cleans entry names and gives
 * each duplicate name in the same directory a numbered suffix, so names never clash or escape.
 */
class ZipSink
{
    private readonly ZipStream $zip;

    /** @var array<string, array<string, true>> Names already used, per directory path. */
    private array $taken = [];

    public function __construct()
    {
        $this->zip = new ZipStream(sendHttpHeaders: false);
    }

    /**
     * Adds an empty directory entry, so an empty folder survives in the zip. Returns its path.
     */
    public function addDirectory(?string $parent, string $name): string
    {
        $path = $this->join($parent, $this->reserve($parent, $name, true));

        $this->zip->addDirectory($path);

        return $path;
    }

    /**
     * @param  resource  $stream  Read to the end, then closed.
     */
    public function addFile(?string $directory, string $name, $stream): void
    {
        $this->zip->addFileFromStream($this->join($directory, $this->reserve($directory, $name, false)), $stream);

        fclose($stream);
    }

    public function finish(): void
    {
        $this->zip->finish();
    }

    /**
     * Returns a name that is unused in the directory. A duplicate gets " (2)" before the extension.
     */
    private function reserve(?string $directory, string $name, bool $isDirectory): string
    {
        $base = $this->clean($name);
        $stem = $isDirectory ? $base : pathinfo($base, PATHINFO_FILENAME);
        $extension = $isDirectory ? '' : pathinfo($base, PATHINFO_EXTENSION);
        $key = $directory ?? '';
        $candidate = $base;

        for ($number = 2; isset($this->taken[$key][strtolower($candidate)]); $number++) {
            $candidate = $stem.' ('.$number.')'.($extension !== '' ? '.'.$extension : '');
        }

        $this->taken[$key][strtolower($candidate)] = true;

        return $candidate;
    }

    /**
     * Removes path separators and control characters, so a name cannot step out of its directory.
     */
    private function clean(string $name): string
    {
        $clean = trim((string) preg_replace('#[\x00-\x1F\x7F/\\\\]+#', '_', $name));

        if ($clean === '' || $clean === '.' || $clean === '..') {
            return 'file';
        }

        return mb_substr($clean, 0, 200);
    }

    private function join(?string $directory, string $name): string
    {
        return $directory === null ? $name : $directory.'/'.$name;
    }
}
