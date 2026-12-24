<?php

namespace Tagler\Modules\Media\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * The chunk does not start where the file ends. The answer holds the real size, so the browser can continue there.
 */
class ChunkOffsetException extends RuntimeException
{
    public function __construct(public readonly int $received)
    {
        parent::__construct('The chunk does not start at the end of the upload.');
    }

    public function render(): JsonResponse
    {
        return response()->json(['received' => $this->received], Response::HTTP_CONFLICT);
    }
}
