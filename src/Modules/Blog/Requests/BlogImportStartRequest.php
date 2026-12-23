<?php

namespace Tagler\Modules\Blog\Requests;

/**
 * The import deletes the current blog, so the user must confirm it.
 */
class BlogImportStartRequest extends BlogImportRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [...parent::rules(), 'confirmed' => ['accepted']];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [...parent::attributes(), 'confirmed' => __('translations.posts.import.confirm')];
    }
}
