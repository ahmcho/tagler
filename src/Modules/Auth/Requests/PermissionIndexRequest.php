<?php

namespace Tagler\Modules\Auth\Requests;

use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Auth\Concerns\FiltersQuery;

class PermissionIndexRequest extends AppFormRequest
{
    use FiltersQuery;

    protected ?string $sortBy = 'name';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => 'string|nullable',
            'description' => 'string|nullable',
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function sortable(): array
    {
        return ['id', 'name', 'description', 'created_at'];
    }
}
