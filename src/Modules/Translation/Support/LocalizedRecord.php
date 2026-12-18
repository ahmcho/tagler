<?php

namespace Tagler\Modules\Translation\Support;

use Illuminate\Database\Eloquent\Model;

/**
 * One locale of a translated model, read from its loaded `model_translations` rows. Fields read as properties, for
 * example `$record->title`. A field with no row reads as null.
 *
 * @property-read string|null $title
 * @property-read string|null $subtitle
 * @property-read string|null $slug
 * @property-read string|null $path
 * @property-read string|null $body
 * @property-read string|null $body_format
 * @property-read string|null $excerpt
 * @property-read string|null $name
 * @property-read string|null $bio
 */
final readonly class LocalizedRecord
{
    /**
     * @param  array<string, string>  $values  field => value
     */
    public function __construct(
        public Model $owner,
        public string $locale,
        public array $values,
    ) {}

    public function __get(string $field): ?string
    {
        return $this->values[$field] ?? null;
    }

    public function __isset(string $field): bool
    {
        return isset($this->values[$field]);
    }
}
