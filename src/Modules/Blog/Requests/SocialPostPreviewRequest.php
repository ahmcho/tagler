<?php

namespace Tagler\Modules\Blog\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Tagler\Modules\Blog\Enums\SocialNetworkEnum;

class SocialPostPreviewRequest extends FormRequest
{
    /**
     * The address may be incomplete, because the form asks while the editor types.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'network' => ['required', 'string', Rule::enum(SocialNetworkEnum::class)],
            'url' => ['required', 'string', 'max:2048'],
        ];
    }
}
