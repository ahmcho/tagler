<?php

namespace Tagler\Modules\Theme\Requests;

/**
 * The editor's unsaved body, as ThemeSourceRequest takes it, and `url`: the public page to show it on. The body is
 * not compiled here, so the preview shows a Twig error with its line instead of refusing it.
 */
class ThemePreviewRequest extends ThemeSourceRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            // A local path only: `//host` or `/\host` would leave the site.
            'url' => ['required', 'string', 'max:2000', 'regex:#^/(?![/\\\\])#'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [];
    }
}
