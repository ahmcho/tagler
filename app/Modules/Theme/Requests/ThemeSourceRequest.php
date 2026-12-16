<?php

namespace App\Modules\Theme\Requests;

use App\Modules\Theme\Contracts\ThemeServiceContract;
use App\Modules\Theme\Enums\ThemeSourceTypeEnum;
use App\Modules\Theme\Support\ThemeRenderer;
use Crud\Requests\AppFormRequest;
use Illuminate\Validation\Validator;
use Twig\Error\Error;

/**
 * A layout, partial or template sends `body`. A content block sends `bodies`, one HTML body for each locale.
 */
class ThemeSourceRequest extends AppFormRequest
{
    protected int $scenario = self::SCENARIO_UPDATE;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        if ($this->sourceType() === ThemeSourceTypeEnum::Content) {
            $locales = implode(',', array_column(config('app.supported_locales', []), 'code'));

            return [
                'bodies' => ['required', 'array:'.$locales],
                'bodies.*' => ['nullable', 'string', 'max:200000'],
            ];
        }

        return [
            'body' => ['nullable', 'string', 'max:200000'],
        ];
    }

    /**
     * Compiles a Twig body as the public site would, so a syntax error or a refused tag blocks the save.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $type = $this->sourceType();

                if (! $type->isTwig() || $validator->errors()->isNotEmpty()) {
                    return;
                }

                $theme = app(ThemeServiceContract::class)->findOrFail((string) $this->route('slug'));

                try {
                    app(ThemeRenderer::class)->compile($theme, $type, (string) $this->route('name'), (string) $this->input('body'));
                } catch (Error $error) {
                    $validator->errors()->add('body', __('theme.errors.twig', [
                        'line' => $error->getTemplateLine(),
                        'message' => $error->getRawMessage(),
                    ]));
                }
            },
        ];
    }

    private function sourceType(): ThemeSourceTypeEnum
    {
        return ThemeSourceTypeEnum::from((string) $this->route('type'));
    }
}
