<?php

namespace Tagler\Modules\Media\Services;

use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tagler\Modules\Media\Support\Nodes\MediaNode;
use Tagler\Modules\Media\Support\Zip\ZipSink;

/**
 * Streams a zip of the given nodes. Each file is read from storage and written out as it goes,
 * so the server never holds a whole archive in memory or on disk.
 */
class MediaZipService
{
    /**
     * @param  list<MediaNode>  $nodes
     */
    public function stream(array $nodes): StreamedResponse
    {
        return response()->streamDownload(function () use ($nodes): void {
            $zip = new ZipSink;

            foreach ($nodes as $node) {
                $node->addToZip($zip, null);
            }

            $zip->finish();
        }, $this->archiveName($nodes), [
            'Content-Type' => 'application/zip',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * A single folder is named after itself. Any other selection gets a timestamp name.
     *
     * @param  list<MediaNode>  $nodes
     */
    private function archiveName(array $nodes): string
    {
        if (count($nodes) === 1 && $nodes[0]->type() === 'folder') {
            return $nodes[0]->name().'.zip';
        }

        return 'media-'.Carbon::now()->format('Ymd-His').'.zip';
    }
}
