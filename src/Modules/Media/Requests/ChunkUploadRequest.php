<?php

namespace Tagler\Modules\Media\Requests;

use Tagler\Crud\Requests\AppFormRequest;

/**
 * One chunk of a file. A feature extends this and sets the size limit of the whole file.
 */
abstract class ChunkUploadRequest extends AppFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'upload_id' => ['required', 'uuid'],
            'offset' => ['required', 'integer', 'min:0'],
            'chunk' => [
                'bail',
                'required',
                'file',
                'max:'.config('modules.media.chunked_upload.chunk_kilobytes'),
                function (string $attribute, mixed $chunk, callable $fail): void {
                    if ($this->integer('offset') + (int) $chunk->getSize() > $this->maxBytes()) {
                        $fail(__('validation.max.file', ['attribute' => $attribute, 'max' => intdiv($this->maxBytes(), 1024)]));
                    }
                },
            ],
        ];
    }

    /**
     * The limit of the whole file.
     */
    abstract protected function maxBytes(): int;
}
