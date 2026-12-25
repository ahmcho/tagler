<?php

namespace Tagler\Modules\Blog\Requests;

use Tagler\Modules\Media\Requests\ChunkUploadRequest;

class BlogDumpUploadRequest extends ChunkUploadRequest
{
    protected function maxBytes(): int
    {
        return config('modules.blog.import.dump.max_megabytes') * 1024 * 1024;
    }
}
