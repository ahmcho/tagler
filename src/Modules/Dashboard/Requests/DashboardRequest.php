<?php

namespace Tagler\Modules\Dashboard\Requests;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Dashboard\Enums\DashboardPeriodEnum;

class DashboardRequest extends AppFormRequest
{
    /**
     * Without this, a reload of a URL with a bad period redirects to itself.
     */
    protected $redirectRoute = 'dashboard';

    /**
     * @return array<string, array<int, string|Enum>>
     */
    public function rules(): array
    {
        return [
            'period' => ['nullable', Rule::enum(DashboardPeriodEnum::class)],
        ];
    }
}
