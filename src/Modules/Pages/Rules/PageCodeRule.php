<?php

namespace Tagler\Modules\Pages\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Tagler\Modules\Pages\Support\PageCode\PageCodeCompiler;

/**
 * A page code section that parses as PHP. The error names the line of the code section.
 */
class PageCodeRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $error = app(PageCodeCompiler::class)->syntaxError((string) $value);

        if ($error !== null) {
            $fail(__('pages.errors.code_syntax', $error));
        }
    }
}
