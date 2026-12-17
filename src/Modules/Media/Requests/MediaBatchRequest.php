<?php

namespace Tagler\Modules\Media\Requests;

use Illuminate\Validation\Rule;
use Tagler\Crud\Requests\AppFormRequest;

/**
 * A batch of checked files and folders. Each batch action names the permissions it needs, and
 * the request checks them, because a batch route has no single model to authorize.
 */
abstract class MediaBatchRequest extends AppFormRequest
{
    public function authorize(): bool
    {
        return collect($this->requiredPermissions())->every(
            fn (string $permission): bool => (bool) $this->user()?->can($permission),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'files' => ['array', 'max:200', $this->allowsFolders() ? 'required_without:folders' : 'required'],
            'files.*' => ['string', Rule::exists('media', 'uuid')],
            'folders' => $this->allowsFolders()
                ? ['array', 'max:100', 'required_without:files']
                : ['prohibited'],
            'folders.*' => ['integer', 'exists:media_folders,id'],
        ];
    }

    /**
     * @return list<string>
     */
    abstract protected function requiredPermissions(): array;

    protected function allowsFolders(): bool
    {
        return true;
    }
}
