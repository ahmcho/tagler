<?php

namespace Tagler\Modules\Blog\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Tagler\Modules\Blog\Models\PostRevision;

/**
 * A revision with one default-locale translation. Pass `post_id` to attach it to a post.
 *
 * @extends Factory<PostRevision>
 */
class PostRevisionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => null,
            'snapshot' => [
                'status' => 'published',
                'publish_date' => null,
                'publish_time' => null,
                'author_id' => null,
                'series_id' => null,
                'series_position' => null,
                'cover' => null,
                'translations' => [
                    config('app.locale') => [
                        'title' => fake()->sentence(3),
                        'subtitle' => null,
                        'slug' => fake()->unique()->slug(2),
                        'excerpt' => null,
                        'body' => null,
                        'body_format' => 'html',
                    ],
                ],
            ],
        ];
    }
}
