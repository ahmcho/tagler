<?php

namespace Tagler\Modules\Blog\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CategoryReorderRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nodes' => ['required', 'array', 'list'],
            'nodes.*.id' => ['required', 'integer', 'distinct'],
            'nodes.*.parent_id' => ['present', 'nullable', 'integer'],
        ];
    }

    /**
     * @return list<array{id: int, parent_id: int|null}>
     */
    public function nodes(): array
    {
        $payload = $this->validated();

        return array_values(array_map(fn (array $node): array => [
            'id' => (int) $node['id'],
            'parent_id' => $node['parent_id'] === null ? null : (int) $node['parent_id'],
        ], $payload['nodes']));
    }
}
