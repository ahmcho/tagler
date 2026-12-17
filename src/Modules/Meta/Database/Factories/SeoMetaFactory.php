<?php

namespace Tagler\Modules\Meta\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Tagler\Modules\Meta\Models\SeoMeta;

/**
 * A meta row with every value automatic. Use `forOwner()` to attach it, then pass the values a test needs.
 *
 * @extends Factory<SeoMeta>
 */
class SeoMetaFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'locale' => config('app.locale'),
            'noindex' => false,
            'nofollow' => false,
        ];
    }

    public function forOwner(Model $owner, ?string $locale = null): static
    {
        return $this->state(fn (): array => [
            'metable_type' => $owner->getMorphClass(),
            'metable_id' => $owner->getKey(),
            'locale' => $locale ?? config('app.locale'),
        ]);
    }
}
