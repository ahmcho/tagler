<?php

namespace Tagler\Modules\Blog\Requests;

use Illuminate\Validation\Rule;
use Tagler\Crud\Requests\AppFormRequest;
use Tagler\Modules\Blog\Enums\BlogImportDriverEnum;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;

/**
 * How to reach the old site. The connection test, the analysis and the import all send it, because the CMS does not
 * save the password.
 */
class BlogImportRequest extends AppFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $isSqlite = $this->input('driver') === BlogImportDriverEnum::Sqlite->value;
        $requiredForServer = $isSqlite ? 'nullable' : 'required';

        return [
            'source' => ['required', Rule::enum(BlogImportSourceEnum::class)],
            'driver' => ['required', Rule::enum(BlogImportDriverEnum::class)],
            'host' => [$requiredForServer, 'string', 'max:255', 'regex:/^[A-Za-z0-9.:_\[\]-]+$/'],
            'port' => ['nullable', 'integer', 'between:1,65535'],
            // For SQLite this is a file name in the import folder.
            'database' => ['required', 'string', 'max:255', ...($isSqlite ? ['regex:/^[A-Za-z0-9_-][A-Za-z0-9._-]*$/'] : ['not_regex:/[;=]/'])],
            'username' => [$requiredForServer, 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'prefix' => ['nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9_]+$/'],
            'site_url' => ['required', 'string', 'max:2048', 'url:http,https'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return array_map(
            fn (string $field): string => __("translations.posts.import.{$field}"),
            array_combine($fields = ['source', 'driver', 'host', 'port', 'database', 'username', 'password', 'prefix', 'site_url'], $fields),
        );
    }
}
