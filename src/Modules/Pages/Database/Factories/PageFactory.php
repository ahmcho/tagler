<?php

namespace Tagler\Modules\Pages\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;
use Tagler\Modules\Pages\Enums\PageStatusEnum;
use Tagler\Modules\Pages\Models\Page;

/**
 * Creates the locale-independent page row. Add a locale with `withTranslation()`.
 *
 * @extends Factory<Page>
 */
class PageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_id' => null,
            'status' => PageStatusEnum::Published,
            'is_homepage' => false,
            'layout' => null,
            'publish_date' => now()->subDay()->toDateString(),
            'publish_time' => now()->subDay()->format('H:i'),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => PageStatusEnum::Draft, 'publish_date' => null, 'publish_time' => null]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (): array => [
            'status' => PageStatusEnum::Scheduled,
            'publish_date' => now()->addDay()->toDateString(),
            'publish_time' => now()->addDay()->format('H:i'),
        ]);
    }

    public function homepage(): static
    {
        return $this->state(fn (): array => ['is_homepage' => true]);
    }

    /**
     * Adds one locale after the page is created. Values not given get the `translationValues()` defaults.
     *
     * @param  array<string, mixed>  $values  field => value
     */
    public function withTranslation(?string $locale = null, array $values = []): static
    {
        return $this->afterCreating(fn (Page $page) => $page->syncTranslations([
            $locale ?? config('app.locale') => self::translationValues($values),
        ]));
    }

    /**
     * One locale's fields: a random title and slug, a path equal to the slug and an HTML body, overridden by `$values`.
     *
     * @param  array<string, mixed>  $values  field => value
     * @return array<string, mixed>
     */
    public static function translationValues(array $values = []): array
    {
        $slug = $values['slug'] ?? fake()->unique()->slug(2);

        return [
            'title' => fake()->sentence(3),
            'slug' => $slug,
            'path' => $slug,
            'body' => '<p>'.fake()->paragraph().'</p>',
            'body_format' => BodyFormatEnum::Html,
            ...$values,
        ];
    }
}
