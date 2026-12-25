<?php

namespace Tagler\Modules\Blog\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Blog\Enums\BlogImportDriverEnum;
use Tagler\Modules\Blog\Models\BlogImportDump;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

/**
 * The connection data of a loaded dump, with the password, because the user can copy it. The login can only read this
 * one database.
 *
 * @mixin BlogImportDump
 */
class BlogImportDumpResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $server = config("database.connections.{$this->source->connection()}");

        return [
            'id' => $this->id,
            'file_name' => $this->file_name,
            'loaded_at' => LocalDateFormatter::dateTime($this->created_at),
            'driver' => BlogImportDriverEnum::MySql,
            'host' => $server['host'],
            'port' => (string) $server['port'],
            'database' => $this->database,
            'username' => $this->username,
            'password' => $this->password,
            'prefix' => $this->prefix,
        ];
    }
}
