<?php

namespace Tagler\Modules\Blog\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tagler\Modules\Blog\Enums\PostStatusEnum;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;

/**
 * Creates the locale-independent post row, live since yesterday. Add a locale with `withTranslation()`.
 *
 * @extends Factory<Post>
 */
class PostFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status' => PostStatusEnum::Published,
            'publish_date' => now()->subDay()->toDateString(),
            'publish_time' => now()->subDay()->format('H:i'),
            'author_id' => null,
            'series_id' => null,
            'series_position' => null,
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => ['status' => PostStatusEnum::Draft, 'publish_date' => null, 'publish_time' => null]);
    }

    public function scheduled(): static
    {
        return $this->state(fn (): array => [
            'status' => PostStatusEnum::Scheduled,
            'publish_date' => now()->addDay()->toDateString(),
            'publish_time' => now()->addDay()->format('H:i'),
        ]);
    }

    /**
     * Adds one locale after the post is created. Values not given get the `translationValues()` defaults.
     *
     * @param  array<string, mixed>  $values  field => value
     */
    public function withTranslation(?string $locale = null, array $values = []): static
    {
        return $this->afterCreating(fn (Post $post) => $post->syncTranslations([
            $locale ?? config('app.locale') => self::translationValues($values),
        ]));
    }

    /**
     * One locale's fields: a random title, slug, excerpt and HTML body, overridden by `$values`.
     *
     * @param  array<string, mixed>  $values  field => value
     * @return array<string, mixed>
     */
    public static function translationValues(array $values = []): array
    {
        return [
            'title' => fake()->sentence(3),
            'slug' => fake()->unique()->slug(2),
            'excerpt' => fake()->sentence(),
            'body' => '<p>'.fake()->paragraph().'</p>',
            'body_format' => BodyFormatEnum::Html,
            ...$values,
        ];
    }
}
