<?php

namespace Tagler\Modules\Blog\Services;

use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Log;
use Tagler\Modules\Auth\Repositories\Contracts\UserRepositoryContract;
use Tagler\Modules\Blog\Enums\BlogImportErrorEnum;
use Tagler\Modules\Blog\Enums\BlogImportKindEnum;
use Tagler\Modules\Blog\Enums\BlogImportStatusEnum;
use Tagler\Modules\Blog\Enums\BlogImportStepEnum;
use Tagler\Modules\Blog\Enums\PostStatusEnum;
use Tagler\Modules\Blog\Exceptions\BlogImportCancelledException;
use Tagler\Modules\Blog\Exceptions\BlogImportException;
use Tagler\Modules\Blog\Factories\BlogImportStrategyFactory;
use Tagler\Modules\Blog\Jobs\RunBlogImport;
use Tagler\Modules\Blog\Repositories\Contracts\CategoryRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\PostRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\SeriesRepositoryContract;
use Tagler\Modules\Blog\Repositories\Contracts\TagRepositoryContract;
use Tagler\Modules\Blog\Services\Contracts\BlogImportServiceContract;
use Tagler\Modules\Blog\Strategies\Contracts\BlogImportStrategyContract;
use Tagler\Modules\Blog\Support\Import\BlogImportFiles;
use Tagler\Modules\Blog\Support\Import\BlogImportNormalizer;
use Tagler\Modules\Blog\Support\Import\BlogImportState;
use Tagler\Modules\Blog\Support\Import\ConnectionGuard;
use Tagler\Modules\Blog\Support\Import\ConnectionSettings;
use Tagler\Modules\Blog\Support\Import\ContentImages;
use Tagler\Modules\Blog\Support\Import\ImageDownloader;
use Tagler\Modules\Blog\Support\Import\ImportedBlog;
use Tagler\Modules\Blog\Support\Import\OldSiteUrls;
use Tagler\Modules\Blog\Support\PublicPostCache;
use Throwable;

/**
 * Runs an import: read the old site, download the images, then replace the blog. The first two steps change nothing
 * in the CMS, so the transaction stays short.
 */
class BlogImportService implements BlogImportServiceContract
{
    /** The analysis lists this many bad records. The count is always complete. */
    private const int MAX_LISTED = 50;

    public function __construct(
        private readonly ConnectionGuard $guard,
        private readonly BlogImportStrategyFactory $strategies,
        private readonly BlogImportNormalizer $normalizer,
        private readonly BlogImportWriter $writer,
        private readonly BlogImportState $state,
        private readonly BlogImportFiles $files,
        private readonly PostRepositoryContract $posts,
        private readonly CategoryRepositoryContract $categories,
        private readonly TagRepositoryContract $tags,
        private readonly SeriesRepositoryContract $series,
        private readonly UserRepositoryContract $users,
        private readonly PublicPostCache $cache,
    ) {}

    public function test(ConnectionSettings $settings): ?BlogImportErrorEnum
    {
        try {
            $this->withStrategy($settings, fn (): null => null);

            return null;
        } catch (BlogImportException $exception) {
            return $exception->error;
        }
    }

    public function start(BlogImportKindEnum $kind, ConnectionSettings $settings, int $userId): ?array
    {
        $runId = $this->state->start($userId, $kind);

        if ($runId === null) {
            return null;
        }

        RunBlogImport::dispatch($runId, $userId, $kind, $settings->encrypt());

        return $this->state($userId);
    }

    public function state(int $userId): ?array
    {
        return $this->state->forUser($userId);
    }

    public function cancel(int $userId): void
    {
        $staleRunId = $this->state->cancel($userId);

        if ($staleRunId !== null) {
            $this->files->cleanUp($staleRunId);
        }
    }

    public function run(string $runId, BlogImportKindEnum $kind, ConnectionSettings $settings, int $userId): void
    {
        try {
            /** @var User $user */
            $user = $this->users->findById($userId);
            $this->state->progress($runId, BlogImportStepEnum::Connecting);
            $blog = $this->readBlog($runId, $settings);

            $summary = $kind === BlogImportKindEnum::Analysis
                ? $this->analysis($blog, new OldSiteUrls($settings->siteUrl, $blog->source->homeUrl))
                : $this->import($runId, $blog, $settings, $user);

            $this->state->finish($runId, BlogImportStatusEnum::Completed, $summary);
        } catch (BlogImportCancelledException) {
            $this->state->finish($runId, BlogImportStatusEnum::Cancelled);
        } catch (BlogImportException $exception) {
            $this->state->finish($runId, BlogImportStatusEnum::Failed, error: $exception->error);
        } catch (Throwable $exception) {
            Log::channel('blog')->error('Blog import failed.', [
                'error' => $exception->getMessage(),
                'at' => $exception->getFile().':'.$exception->getLine(),
            ]);
            $this->state->finish($runId, BlogImportStatusEnum::Failed, error: BlogImportErrorEnum::Unexpected);
        } finally {
            $this->files->cleanUp($runId);
        }
    }

    public function abandon(string $runId): void
    {
        $this->files->cleanUp($runId);
        $this->state->finish($runId, BlogImportStatusEnum::Failed, error: BlogImportErrorEnum::Unexpected);
    }

    private function readBlog(string $runId, ConnectionSettings $settings): ImportedBlog
    {
        $source = $this->withStrategy($settings, function (BlogImportStrategyContract $strategy) use ($runId) {
            $this->state->progress($runId, BlogImportStepEnum::Reading);

            return $strategy->read();
        });

        $this->state->progress($runId, BlogImportStepEnum::Checking);
        $blog = $this->normalizer->normalize($source, new OldSiteUrls($settings->siteUrl, $source->homeUrl));

        // An empty source would only delete the blog.
        if ($blog->posts === []) {
            throw new BlogImportException(BlogImportErrorEnum::NoPosts);
        }

        return $blog;
    }

    /**
     * @template TResult
     *
     * @param  callable(BlogImportStrategyContract): TResult  $callback
     * @return TResult
     */
    private function withStrategy(ConnectionSettings $settings, callable $callback): mixed
    {
        return $this->guard->read($settings, function (Connection $connection) use ($settings, $callback): mixed {
            $strategy = $this->strategies->make($settings->source, $connection);

            if (! $strategy->isCompatible()) {
                throw new BlogImportException(BlogImportErrorEnum::WrongSource);
            }

            return $callback($strategy);
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function analysis(ImportedBlog $blog, OldSiteUrls $oldSite): array
    {
        $statuses = array_count_values(array_map(fn ($post): string => $post->status->value, $blog->posts));
        $emails = array_unique(array_map(fn ($post): string => (string) $post->authorEmail, $blog->posts));

        return [
            'posts' => count($blog->posts),
            'published' => $statuses[PostStatusEnum::Published->value] ?? 0,
            'scheduled' => $statuses[PostStatusEnum::Scheduled->value] ?? 0,
            'draft' => $statuses[PostStatusEnum::Draft->value] ?? 0,
            'categories' => count($blog->categories),
            'tags' => count($blog->tags),
            'images' => count($this->imageUrls($blog, $oldSite)),
            'authors' => count($emails),
            'matched_authors' => count($this->writer->matchAuthors($blog)),
            'plugin' => $blog->source->plugin->value,
            'languages' => $blog->source->languages,
            'skipped_languages' => $blog->skippedLanguages,
            'copied_locales' => $blog->copiedLocales,
            'skipped_count' => count($blog->skipped),
            'skipped' => array_slice($blog->skipped, 0, self::MAX_LISTED),
            'deletes' => [
                'posts' => $this->posts->count(),
                'categories' => $this->categories->count(),
                'tags' => $this->tags->count(),
                'series' => $this->series->count(),
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function import(string $runId, ImportedBlog $blog, ConnectionSettings $settings, User $user): array
    {
        $oldSite = new OldSiteUrls($settings->siteUrl, $blog->source->homeUrl);
        $urls = $this->imageUrls($blog, $oldSite);
        $images = $this->downloadImages($runId, $urls, new ImageDownloader($oldSite, $this->files->folder($runId)));

        activity()->withoutLogs(fn () => $this->writer->replace($runId, $blog, $images, $user));

        $summary = [
            'posts' => count($blog->posts),
            'categories' => count($blog->categories),
            'tags' => count($blog->tags),
            'images' => count($images),
            'missing_images' => count($urls) - count($images),
            'skipped_count' => count($blog->skipped),
        ];

        // The data is saved, so a problem here must not report a failed import.
        try {
            $this->cache->flushAll();
            activity()->causedBy($user)->event('imported')
                ->withProperties(['attributes' => ['source' => $settings->source->value, ...$summary]])
                ->log('imported');
        } catch (Throwable $exception) {
            Log::channel('blog')->error('Blog import: the cache or the log entry failed.', ['error' => $exception->getMessage()]);
        }

        return $summary;
    }

    /**
     * @param  list<string>  $urls
     * @return array<string, string> address => downloaded file
     */
    private function downloadImages(string $runId, array $urls, ImageDownloader $downloader): array
    {
        $images = [];
        $this->state->progress($runId, BlogImportStepEnum::Images, 0, count($urls));

        foreach ($urls as $index => $url) {
            $path = $downloader->download($url);

            if ($path !== null) {
                $images[$url] = $path;
            }

            $this->state->progress($runId, BlogImportStepEnum::Images, $index + 1, count($urls));
        }

        return $images;
    }

    /**
     * The images on the old site, each once. Images on other sites keep their address.
     *
     * @return list<string>
     */
    private function imageUrls(ImportedBlog $blog, OldSiteUrls $oldSite): array
    {
        $urls = [];

        foreach ($blog->posts as $post) {
            $urls[] = $post->coverUrl;

            foreach ($post->translations as $fields) {
                array_push($urls, ...ContentImages::find($fields['body'] ?? ''));
            }
        }

        return array_values(array_filter(
            array_unique(array_filter($urls)),
            fn (string $url): bool => $oldSite->downloadUrl($url) !== null,
        ));
    }
}
