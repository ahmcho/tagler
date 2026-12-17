<?php

namespace Tagler\Modules\Theme\Requests;

use Illuminate\Validation\Validator;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Support\ThemeRenderer;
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
     * Compiles a Twig body as the public site would, so a syntax error or a refused tag blocks the save. A new
     * content block with every locale empty would store nothing, so it is refused.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $type = $this->sourceType();

                if ($type === ThemeSourceTypeEnum::Content && $validator->errors()->isEmpty() && $this->storesNothing()) {
                    $validator->errors()->add('bodies', __('theme.errors.content_empty'));

                    return;
                }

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

    private function storesNothing(): bool
    {
        $bodies = array_filter((array) $this->input('bodies'), fn (mixed $body): bool => is_string($body) && $body !== '');

        return $bodies === [] && ! app(ThemeServiceContract::class)->findOrFail((string) $this->route('slug'))
            ->has(ThemeSourceTypeEnum::Content, (string) $this->route('name'));
    }

    private function sourceType(): ThemeSourceTypeEnum
    {
        return ThemeSourceTypeEnum::from((string) $this->route('type'));
    }
}
