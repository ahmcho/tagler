<?php

namespace Tagler\Modules\Blog\Support\Import;

use Illuminate\Support\Facades\Crypt;
use SensitiveParameter;
use Tagler\Modules\Blog\Enums\BlogImportDriverEnum;
use Tagler\Modules\Blog\Enums\BlogImportSourceEnum;

/**
 * How to reach the old site. Holds a password, so a job carries only the encrypted form.
 */
final readonly class ConnectionSettings
{
    public function __construct(
        public BlogImportSourceEnum $source,
        public BlogImportDriverEnum $driver,
        public string $host,
        public ?int $port,
        public string $database,
        public string $username,
        #[SensitiveParameter] public string $password,
        public string $prefix,
        public string $siteUrl,
    ) {}

    /**
     * @param  array<string, mixed>  $payload  the validated input of `BlogImportRequest`
     */
    public static function fromPayload(#[SensitiveParameter] array $payload): self
    {
        return new self(
            source: BlogImportSourceEnum::from($payload['source']),
            driver: BlogImportDriverEnum::from($payload['driver']),
            host: (string) ($payload['host'] ?? ''),
            port: isset($payload['port']) ? (int) $payload['port'] : null,
            database: $payload['database'],
            username: (string) ($payload['username'] ?? ''),
            password: (string) ($payload['password'] ?? ''),
            prefix: (string) ($payload['prefix'] ?? ''),
            siteUrl: rtrim($payload['site_url'], '/'),
        );
    }

    public static function decrypt(#[SensitiveParameter] string $encrypted): self
    {
        return self::fromPayload(Crypt::decrypt($encrypted));
    }

    public function encrypt(): string
    {
        return Crypt::encrypt([
            'source' => $this->source->value,
            'driver' => $this->driver->value,
            'host' => $this->host,
            'port' => $this->port,
            'database' => $this->database,
            'username' => $this->username,
            'password' => $this->password,
            'prefix' => $this->prefix,
            'site_url' => $this->siteUrl,
        ]);
    }
}
