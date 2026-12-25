<?php

namespace Tagler\Modules\Blog\Services;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Tagler\Crud\Services\BaseCrudService;
use Tagler\Modules\Auth\Enums\MediaCollectionEnum;
use Tagler\Modules\Auth\Repositories\Contracts\UserRepositoryContract;
use Tagler\Modules\Blog\Enums\PostStatusEnum;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\PostRevision;
use Tagler\Modules\Blog\Repositories\Contracts\CategoryRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\PostRevisionRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\SeriesRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\TagRepositoryContract;
use Tagler\Modules\Blog\Services\Contracts\PostServiceContract;
use Tagler\Modules\Blog\Support\PublicPostCache;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use Tagler\Modules\Meta\Repositories\Contracts\SeoMetaRepositoryContract;
use Tagler\Modules\Meta\Resources\SeoMetaFormResource;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;
use Tagler\Modules\Pages\Support\PageHtmlSanitizer;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

/**
 * Owns the post rules: translations with their meta, the cover, the place of a post in its series and the
 * revision taken on each save.
 */
use function Illuminate\Support\enum_value;

class PostService extends BaseCrudService implements PostServiceContract
{
    public function __construct(
        private readonly PostRepositoryContract $postRepository,
        private readonly PostRevisionRepositoryContract $revisionRepository,
        private readonly SeriesRepositoryContract $seriesRepository,
        private readonly CategoryRepositoryContract $categoryRepository,
        private readonly TagRepositoryContract $tagRepository,
        private readonly UserRepositoryContract $userRepository,
        private readonly SeoMetaRepositoryContract $seoMetaRepository,
        private readonly MediaRepositoryContract $mediaRepository,
        private readonly PublicPostCache $cache,
    ) {
        parent::__construct($postRepository);
    }

    public function create(array $payload): Model
    {
        return DB::transaction(function () use ($payload): Model {
            /** @var Post $post */
            $post = $this->postRepository->create($this->postAttributes($payload));

            $this->saveContent($post, null, $payload);

            return $post;
        });
    }

    public function update(int|Model $modelOrModelId, array $payload): Model
    {
        return DB::transaction(function () use ($modelOrModelId, $payload): Model {
            /** @var Post $post */
            $post = $this->postRepository->findById($modelOrModelId);
            $previousSeriesId = $post->series_id;

            /** @var Post $post */
            $post = $this->postRepository->update($post, $this->postAttributes($payload));

            $this->saveContent($post, $previousSeriesId, $payload);

            return $post;
        });
    }

    /**
     * A deleted part leaves a gap, so the rest of its series is renumbered.
     */
    public function delete(int|Model $modelOrModelId): bool
    {
        /** @var Post $post */
        $post = $modelOrModelId instanceof Model ? $modelOrModelId : $this->postRepository->findById($modelOrModelId);
        $seriesId = $post->series_id;

        return DB::transaction(function () use ($post, $seriesId): bool {
            $deleted = $this->postRepository->deleteById($post);

            if ($seriesId !== null) {
                $this->renumber($this->postRepository->seriesParts($seriesId)->all());
            }

            return $deleted;
        });
    }

    public function publish(Post $post): Post
    {
        $post->fill($this->stampPublishDate([
            'status' => PostStatusEnum::Published,
            'publish_date' => $post->publish_date,
            'publish_time' => $post->publish_time,
        ]));
        $post->save();

        return $post;
    }

    public function unpublish(Post $post): Post
    {
        $post->status = PostStatusEnum::Draft;
        $post->save();

        return $post;
    }

    /**
     * Mass queries run no model events, so the activity log and the cache clear are done here.
     */
    public function updateStatusMany(array $ids, PostStatusEnum $status, ?string $publishDate = null, ?string $publishTime = null): int
    {
        $posts = $this->postRepository->findByIds($ids);

        DB::transaction(function () use ($posts, $status, $publishDate, $publishTime): void {
            // Posts with and without a date can get different values, so there are at most two updates.
            foreach ($posts->partition(fn (Post $post): bool => $post->publish_date === null) as $group) {
                if ($group->isEmpty()) {
                    continue;
                }

                $attributes = match (true) {
                    $status === PostStatusEnum::Scheduled => ['status' => $status, 'publish_date' => $publishDate, 'publish_time' => $publishTime],
                    $group->first()->publish_date === null => $this->stampPublishDate(['status' => $status, 'publish_date' => null, 'publish_time' => null]),
                    default => ['status' => $status],
                };

                $this->postRepository->updateByIds($group->modelKeys(), $attributes);
                $group->each(fn (Post $post): Post => $post->fill($attributes));
            }
        });

        $posts->each(fn (Post $post) => $post->logMassUpdate());
        $this->cache->flushAll();

        return $posts->count();
    }

    public function deleteMany(array $ids): int
    {
        $posts = $this->postRepository->findByIds($ids);

        $deleted = DB::transaction(function () use ($posts): int {
            $deleted = $this->postRepository->deleteByIds($posts->modelKeys());

            foreach ($posts->pluck('series_id')->filter()->unique() as $seriesId) {
                $this->renumber($this->postRepository->seriesParts($seriesId)->all());
            }

            return $deleted;
        });

        $posts->each(fn (Post $post) => $post->logMassDelete());
        $this->cache->flushAll();

        return $deleted;
    }

    /**
     * Saves each post one by one, so model events and the activity log run for every change.
     */
    public function publishDueScheduled(CarbonInterface $now): int
    {
        $posts = $this->postRepository->dueScheduledPosts($now);

        foreach ($posts as $post) {
            $this->publish($post);
        }

        return $posts->count();
    }

    public function revisions(Post $post): Collection
    {
        return $this->revisionRepository->latestForPost($post, (int) config('modules.blog.revisions.keep'));
    }

    public function findRevision(Post $post, int $revisionId): ?PostRevision
    {
        return $this->revisionRepository->findForPost($post, $revisionId);
    }

    public function slugIsTaken(string $locale, string $slug, ?int $ignorePostId = null): bool
    {
        return $this->postRepository->slugIsTaken($locale, $slug, $ignorePostId);
    }

    public function searchAuthors(string $term): LengthAwarePaginator
    {
        return $this->userRepository->search($term);
    }

    public function searchSeries(string $term): LengthAwarePaginator
    {
        return $this->seriesRepository->search($term);
    }

    public function searchCategories(string $term): LengthAwarePaginator
    {
        return $this->categoryRepository->search($term);
    }

    public function searchTags(string $term): LengthAwarePaginator
    {
        return $this->tagRepository->search($term);
    }

    /**
     * Everything a save writes after the post row: translations, meta, cover, categories, tags, series place and the
     * revision. The public post props read categories and tags on each request, so the pivots need no cache clear.
     *
     * @param  array<string, mixed>  $payload
     */
    private function saveContent(Post $post, ?int $previousSeriesId, array $payload): void
    {
        $this->syncTranslations($post, $payload['translations']);
        $this->syncCover($post, $payload['cover'] ?? null);
        $post->categories()->sync($payload['category_ids'] ?? []);
        $post->tags()->sync($payload['tag_ids'] ?? []);
        $this->placeInSeries($post, $previousSeriesId, isset($payload['series_position']) ? (int) $payload['series_position'] : null);
        $this->recordRevision($post);
    }

    /**
     * Writes the translations in one sync, so the change is logged once. A locale with a blank title or slug is
     * removed, with its meta.
     *
     * @param  array<string, array<string, mixed>>  $translations
     */
    private function syncTranslations(Post $post, array $translations): void
    {
        $active = array_filter(
            $translations,
            fn (array $translation): bool => filled($translation['title'] ?? null) && filled($translation['slug'] ?? null),
        );
        $removed = array_values(array_diff($post->load('translations')->availableLocales(), array_keys($active)));
        $byLocale = array_fill_keys($removed, ['title' => null]);

        foreach ($active as $locale => $translation) {
            $format = BodyFormatEnum::tryFrom((string) ($translation['body_format'] ?? '')) ?? BodyFormatEnum::Html;

            $byLocale[$locale] = [
                'title' => $translation['title'],
                'subtitle' => $translation['subtitle'] ?? null,
                'slug' => $translation['slug'],
                'excerpt' => $translation['excerpt'] ?? null,
                'body' => $this->cleanBody($translation['body'] ?? null, $format),
                'body_format' => $format,
            ];
        }

        $post->syncTranslations($byLocale);

        foreach ($removed as $locale) {
            $this->seoMetaRepository->deleteFor($post, $locale);
        }

        foreach ($active as $locale => $translation) {
            if (is_array($translation['meta'] ?? null)) {
                $this->seoMetaRepository->saveFor($post, (string) $locale, $translation['meta']);
            }
        }
    }

    /**
     * HTML from the editor is sanitised before it is stored. Markdown is stored as written.
     */
    private function cleanBody(?string $body, BodyFormatEnum $format): ?string
    {
        if (! filled($body)) {
            return null;
        }

        return $format === BodyFormatEnum::Markdown ? $body : app(PageHtmlSanitizer::class)->sanitize($body);
    }

    private function syncCover(Post $post, ?string $uuid): void
    {
        $media = filled($uuid) ? $this->mediaRepository->findByUuid($uuid) : null;

        if ($media === null) {
            $post->detachCollection(MediaCollectionEnum::CoverCollection->value);
        } elseif ($post->coverImage()?->isNot($media) ?? true) {
            $post->attachSingle(MediaCollectionEnum::CoverCollection->value, $media);
        }

        $post->unsetRelation('cover');
    }

    /**
     * Gives the post its place among the other parts and numbers the parts from 1. A requested position wins. A post
     * that joins a series without one goes after every part published before it, and the parts after it move down.
     * A post that stays in its series without a requested position keeps its place.
     */
    private function placeInSeries(Post $post, ?int $previousSeriesId, ?int $requestedPosition): void
    {
        if ($previousSeriesId !== null && $previousSeriesId !== $post->series_id) {
            $this->renumber($this->postRepository->seriesParts($previousSeriesId, $post->id)->all());
        }

        if ($post->series_id === null) {
            return;
        }

        $others = $this->postRepository->seriesParts($post->series_id, $post->id)->all();
        $index = match (true) {
            $requestedPosition !== null => $requestedPosition - 1,
            $previousSeriesId === $post->series_id && $post->series_position !== null => $post->series_position - 1,
            default => count(array_filter($others, fn (Post $other): bool => $this->publishOrder($other) <= $this->publishOrder($post))),
        };

        array_splice($others, max(0, min($index, count($others))), 0, [$post]);

        $this->renumber($others);
        $post->series_position = array_search($post, $others, true) + 1;
        $post->syncOriginalAttribute('series_position');
    }

    /**
     * A part without a publish date sorts after every dated part.
     */
    private function publishOrder(Post $post): int
    {
        return $post->publishAt()?->getTimestamp() ?? PHP_INT_MAX;
    }

    /**
     * Numbers the given parts 1, 2, 3… in their order, then clears the post cache once.
     *
     * @param  array<int, Post>  $parts
     */
    private function renumber(array $parts): void
    {
        $positions = [];

        foreach (array_values($parts) as $index => $part) {
            if ($part->series_position !== $index + 1) {
                $positions[$part->id] = $index + 1;
            }
        }

        $this->postRepository->savePositions($positions);
        $this->cache->flushAll();
    }

    /**
     * Saves the post as it is now, after an explicit create or update. Publish changes are not saves.
     */
    private function recordRevision(Post $post): void
    {
        $post->load(['translations', 'cover', 'categories:id', 'tags:id', 'seoMeta.ogImage', 'seoMeta.twitterImage']);

        $this->revisionRepository->create([
            'post_id' => $post->id,
            'user_id' => auth()->user()?->id,
            'snapshot' => $this->snapshotOf($post),
        ]);

        $this->revisionRepository->pruneForPost($post, (int) config('modules.blog.revisions.keep'));
    }

    /**
     * The post in the same shape as a save payload, so a revision can be loaded back into the form.
     *
     * @return array<string, mixed>
     */
    private function snapshotOf(Post $post): array
    {
        return [
            'status' => $post->status,
            'publish_date' => $post->publish_date?->toDateString(),
            'publish_time' => $post->publish_time,
            'author_id' => $post->author_id,
            'series_id' => $post->series_id,
            'series_position' => $post->series_position,
            'code' => $post->code,
            'social_network' => $post->social_network,
            'social_url' => $post->social_url,
            'cover' => $post->coverImage()?->uuid,
            'category_ids' => $post->categories->modelKeys(),
            'tag_ids' => $post->tags->modelKeys(),
            'translations' => collect($post->translationsMap())
                ->only($post->availableLocales())
                ->map(fn (array $values, string $locale): array => [
                    'title' => $values['title'],
                    'subtitle' => $values['subtitle'] ?? null,
                    'slug' => $values['slug'],
                    'excerpt' => $values['excerpt'] ?? null,
                    'body' => $values['body'] ?? null,
                    'body_format' => $values['body_format'] ?? BodyFormatEnum::Html->value,
                    'meta' => SeoMetaFormResource::make($post->seoMetaFor($locale))->resolve(),
                ])
                ->all(),
        ];
    }

    /**
     * The post columns of a save. The code section changes only when the payload holds it, because the request
     * leaves it out for users who may not edit it. The linked social post also stays when the payload leaves it out.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function postAttributes(array $payload): array
    {
        return [
            ...$this->stampPublishDate([
                'status' => $payload['status'],
                'publish_date' => $payload['publish_date'] ?? null,
                'publish_time' => $payload['publish_time'] ?? null,
            ]),
            'author_id' => $payload['author_id'] ?? null,
            'series_id' => $payload['series_id'] ?? null,
            ...(($payload['series_id'] ?? null) === null ? ['series_position' => null] : []),
            ...Arr::only($payload, ['code', 'social_network', 'social_url']),
        ];
    }

    /**
     * A published post without a date gets the current date and time, so the blog list and the series order can
     * sort it.
     *
     * @param  array{status: PostStatusEnum|string, publish_date: mixed, publish_time: mixed}  $attributes
     * @return array{status: PostStatusEnum|string, publish_date: mixed, publish_time: mixed}
     */
    private function stampPublishDate(array $attributes): array
    {
        if (enum_value($attributes['status']) !== PostStatusEnum::Published->value || filled($attributes['publish_date'])) {
            return $attributes;
        }

        $now = LocalDateFormatter::now();

        return [...$attributes, 'publish_date' => $now->toDateString(), 'publish_time' => $now->format('H:i')];
    }
}
