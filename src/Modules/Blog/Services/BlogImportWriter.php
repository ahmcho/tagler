<?php

namespace Tagler\Modules\Blog\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tagler\Modules\Auth\Repositories\Contracts\UserRepositoryContract;
use Tagler\Modules\Blog\Enums\BlogImportStepEnum;
use Tagler\Modules\Blog\Repositories\Contracts\CategoryRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\SeriesRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\TagRepositoryContract;
use Tagler\Modules\Blog\Support\Import\BlogImportFiles;
use Tagler\Modules\Blog\Support\Import\BlogImportState;
use Tagler\Modules\Blog\Support\Import\ContentImages;
use Tagler\Modules\Blog\Support\Import\ImportedBlog;
use Tagler\Modules\Blog\Support\Import\ImportedPost;
use Tagler\Modules\Blog\Support\Import\ImportedTerm;
use Tagler\Modules\Media\Enums\MediaVisibilityEnum;
use Tagler\Modules\Media\Models\Media;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use Tagler\Modules\Media\Services\Contracts\MediaServiceContract;
use Tagler\Modules\Media\Services\MediaUrlService;
use Tagler\Modules\Meta\Rules\SocialImageRule;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

/**
 * Replaces the whole blog with an imported one, in one transaction. It does not know which CMS the data comes from.
 */
class BlogImportWriter
{
    public function __construct(
        private readonly PostRepositoryContract $posts,
        private readonly CategoryRepositoryContract $categories,
        private readonly TagRepositoryContract $tags,
        private readonly SeriesRepositoryContract $series,
        private readonly UserRepositoryContract $users,
        private readonly MediaRepositoryContract $mediaRepository,
        private readonly MediaServiceContract $mediaService,
        private readonly MediaUrlService $mediaUrls,
        private readonly BlogImportState $state,
        private readonly BlogImportFiles $files,
    ) {}

    /**
     * An exception, also the one of a cancel, rolls everything back. The caller then deletes the new files.
     *
     * @param  array<string, string>  $images  address on the old site => downloaded file
     */
    public function replace(string $runId, ImportedBlog $blog, array $images, User $user): void
    {
        DB::transaction(function () use ($runId, $blog, $images, $user): void {
            $this->state->progress($runId, BlogImportStepEnum::Deleting);
            $this->posts->deleteAll();
            $this->categories->deleteAll();
            $this->tags->deleteAll();
            $this->series->deleteAll();

            $total = count($images) + count($blog->posts);
            $this->state->progress($runId, BlogImportStepEnum::Saving, 0, $total);

            $media = [];

            foreach ($images as $url => $path) {
                $media[$url] = $this->saveImage($runId, $url, $path, $user);
                $this->state->progress($runId, BlogImportStepEnum::Saving, count($media), $total);
            }

            $categoryIds = $this->saveCategories($blog->categories);
            $tagIds = [];

            foreach ($blog->tags as $tag) {
                $tagIds[$tag->key] = $this->tags->insertImported([], $tag->translations);
            }

            $authors = $this->authorIds($blog, $user);

            foreach ($blog->posts as $index => $post) {
                $this->savePost($post, $authors[$post->authorEmail ?? ''] ?? $user->id, $media, $categoryIds, $tagIds);
                $this->state->progress($runId, BlogImportStepEnum::Saving, count($media) + $index + 1, $total);
            }

            // The last chance to cancel. After the commit the import is done.
            $this->state->ensureActive($runId);
        });
    }

    /**
     * The users with the email of an old author.
     *
     * @return array<string, int> email => user id
     */
    public function matchAuthors(ImportedBlog $blog): array
    {
        $ids = [];

        foreach (array_unique(array_filter(array_map(fn (ImportedPost $post): ?string => $post->authorEmail, $blog->posts))) as $email) {
            $id = ($this->users->findByEmail($email) ?? $this->users->findByEmail(strtolower($email)))?->id;

            if ($id !== null) {
                $ids[$email] = $id;
            }
        }

        return $ids;
    }

    /**
     * @return array<string, int>
     */
    private function authorIds(ImportedBlog $blog, User $user): array
    {
        // Posts without an author have the key '' and belong to the user who imports.
        return ['' => $user->id, ...$this->matchAuthors($blog)];
    }

    private function saveImage(string $runId, string $url, string $path, User $user): Media
    {
        $existing = $this->mediaRepository->findPublicByChecksum((string) hash_file('sha256', $path));

        if ($existing !== null) {
            return $existing;
        }

        $name = rawurldecode(basename((string) parse_url($url, PHP_URL_PATH)));
        $media = $this->mediaService->upload(
            new UploadedFile($path, $name === '' ? 'image' : $name, test: true),
            ['visibility' => MediaVisibilityEnum::Public->value],
            $user,
        );
        $this->files->remember($runId, $media);

        return $media;
    }

    /**
     * Saves parents before children and counts the nested set bounds. A category whose parent is missing, or is
     * below the category itself, becomes a root.
     *
     * @param  list<ImportedTerm>  $categories
     * @return array<string, int> key => id
     */
    private function saveCategories(array $categories): array
    {
        $byKey = array_column($categories, null, 'key');
        $children = [];
        $ids = [];
        $bound = 0;

        foreach ($categories as $category) {
            $children[isset($byKey[$category->parentKey ?? '']) ? $category->parentKey : ''][] = $category;
        }

        $save = function (ImportedTerm $category, ?int $parentId) use (&$save, &$ids, &$bound, $children): void {
            if (isset($ids[$category->key])) {
                return;
            }

            $left = ++$bound;
            $id = $ids[$category->key] = $this->categories->insertImported(['parent_id' => $parentId, '_lft' => $left, '_rgt' => 0], $category->translations);

            foreach ($children[$category->key] ?? [] as $child) {
                $save($child, $id);
            }

            $this->categories->saveRightBound($id, ++$bound);
        };

        // The second pass finds only categories in a loop, which no root leads to.
        foreach ([...($children[''] ?? []), ...$categories] as $category) {
            $save($category, null);
        }

        return $ids;
    }

    /**
     * @param  array<string, Media>  $media
     * @param  array<string, int>  $categoryIds
     * @param  array<string, int>  $tagIds
     */
    private function savePost(ImportedPost $post, int $authorId, array $media, array $categoryIds, array $tagIds): void
    {
        $publishAt = $post->publishAt?->setTimezone(LocalDateFormatter::timezone());
        $translations = array_map(fn (array $fields): array => isset($fields['body'])
            ? [...$fields, 'body' => ContentImages::map($fields['body'], fn (string $url): ?string => isset($media[$url]) ? $this->mediaUrls->publicPath($media[$url]) : null)]
            : $fields, $post->translations);

        $postId = $this->posts->insertImported([
            'status' => $post->status->value,
            'publish_date' => $publishAt?->toDateString(),
            'publish_time' => $publishAt?->format('H:i'),
            'author_id' => $authorId,
            'social_posts' => json_encode($post->socialPosts, JSON_THROW_ON_ERROR),
            ...($post->createdAt === null ? [] : ['created_at' => $post->createdAt]),
        ], $translations);

        $cover = $media[$post->coverUrl ?? ''] ?? null;

        $this->posts->linkImported(
            postId: $postId,
            categoryIds: array_values(array_intersect_key($categoryIds, array_flip($post->categoryKeys))),
            tagIds: array_values(array_intersect_key($tagIds, array_flip($post->tagKeys))),
            coverId: SocialImageRule::accepts($cover) ? $cover?->id : null,
        );
    }
}
