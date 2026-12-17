<?php

namespace Tagler\Modules\Media\Support\Nodes;

/**
 * Counts the items that worked and lists the items that were skipped, with the reason.
 */
class MediaBatchReport
{
    private int $done = 0;

    /** @var list<array{type: string, id: string, name: string, reason: string}> */
    private array $skipped = [];

    public function done(): void
    {
        $this->done++;
    }

    public function skip(string $type, string $id, string $name, string $reason): void
    {
        $this->skipped[] = compact('type', 'id', 'name', 'reason');
    }

    /**
     * @return array{done: int, skipped: list<array{type: string, id: string, name: string, reason: string}>}
     */
    public function toArray(): array
    {
        return [
            'done' => $this->done,
            'skipped' => $this->skipped,
        ];
    }
}
