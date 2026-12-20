<?php

namespace Tagler\Modules\Pages\Support\PageCode;

use Illuminate\Database\Eloquent\Model;

/**
 * The code section editor of the page and post forms, with translated labels.
 */
final class PageCodeEditorField
{
    /**
     * The editor, or null when code sections are off or the current user may not edit them for this model class.
     * The model's policy decides with its `editCode` ability.
     *
     * @param  class-string<Model>  $modelClass
     * @return array{label: string, help: string}|null
     */
    public static function for(string $modelClass): ?array
    {
        if (! PageCodeRunner::isEnabled() || ! (bool) auth()->user()?->can('editCode', $modelClass)) {
            return null;
        }

        return [
            'label' => __('pages.form.code'),
            'help' => __('pages.form.code_help'),
        ];
    }
}
