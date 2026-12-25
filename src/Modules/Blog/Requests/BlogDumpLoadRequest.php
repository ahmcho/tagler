<?php

namespace Tagler\Modules\Blog\Requests;

use Illuminate\Validation\Rule;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;

/**
 * An uploaded dump and the system it comes from. The name is only for the user, because the chunks have none.
 */
class BlogDumpLoadRequest extends AppFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'source' => ['required', Rule::enum(BlogImportSourceEnum::class)],
            'upload_id' => ['required', 'uuid'],
            'file_name' => ['required', 'string', 'max:255'],
        ];
    }
}
