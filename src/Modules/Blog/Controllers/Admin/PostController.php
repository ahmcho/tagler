<?php

namespace Tagler\Modules\Blog\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tagler\Modules\Auth\Concerns\RendersSearchResults;
use Tagler\Modules\Blog\Concerns\HasPostFormValues;
use Tagler\Modules\Blog\Enums\SocialNetworkEnum;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\PostRevision;
use Tagler\Modules\Blog\Requests\PostRequest;
use Tagler\Modules\Blog\Requests\SocialPostPreviewRequest;
use Tagler\Modules\Blog\Resources\AuthorSearchResource;
use Tagler\Modules\Blog\Resources\CategorySearchResource;
use Tagler\Modules\Blog\Resources\PostResource;
use Tagler\Modules\Blog\Resources\PostRevisionResource;
use Tagler\Modules\Blog\Resources\SeriesSearchResource;
use Tagler\Modules\Blog\Resources\TagSearchResource;
use Tagler\Modules\Blog\Services\Contracts\PostServiceContract;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Settings\Support\LocalDateFormatter;
use Tagler\Modules\Translation\Concerns\HasLocalization;

class PostController extends Controller
{
    use HasLocalization, HasPostFormValues, RendersSearchResults;

    public function __construct(
        private readonly PostServiceContract $service,
    ) {
        $this->authorizeResource(Post::class, 'post');
    }

    public function index(PostRequest $request): Response
    {
        $paginator = $this->service->getAllPaginated(
            requestParser: $request->parser(),
            columns: ['*'],
            relations: ['translations', 'author:id,name', 'series.translations'],
        );

        $payload = $request->validated();

        return Inertia::render('posts/index', [
            'posts' => [
                'data' => PostResource::collection($paginator->items())->resolve(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
            'filters' => (object) [...$request->filters(), ...$request->only(['sort', 'direction'])],
            'status' => session('status'),
            'locales' => $this->localeOptions(),
            'selectedAuthor' => $this->authorOption($payload['author_id'] ?? null),
            'selectedSeries' => $this->seriesOption($payload['series_id'] ?? null),
            'selectedCategory' => $this->categoryOptions([$payload['category_id'] ?? null])[0] ?? null,
            'selectedTag' => $this->tagOptions([$payload['tag_id'] ?? null])[0] ?? null,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('posts/create', [
            ...$this->formProps(null),
            'model' => $this->formModel(null, $this->postValues(null)),
        ]);
    }

    public function store(PostRequest $request): RedirectResponse
    {
        $this->service->create($request->payload());

        return redirect()->route('posts.index')->with('status', __('blog.messages.created'));
    }

    /**
     * With `?revision=` the form opens filled from that revision. Nothing is saved until the user clicks Save.
     */
    public function edit(Request $request, Post $post): Response
    {
        $revision = $this->requestedRevision($request, $post);
        $post->load(['translations', 'cover', 'seoMeta.ogImage', 'seoMeta.twitterImage']);

        return Inertia::render('posts/edit', [
            ...$this->formProps($post),
            'model' => $this->formModel($post, $revision->snapshot ?? $this->postValues($post)),
            'revisions' => PostRevisionResource::collection($this->service->revisions($post)->values())->resolve(),
            'loadedRevision' => $revision === null ? null : [
                'id' => $revision->id,
                'created_at' => $revision->created_at->format('Y-m-d H:i'),
            ],
        ]);
    }

    public function update(PostRequest $request, Post $post): RedirectResponse
    {
        $this->service->update($post, $request->payload());

        return redirect()->route('posts.index')->with('status', __('blog.messages.updated'));
    }

    public function destroy(Post $post): RedirectResponse
    {
        $this->service->delete($post);

        return redirect()->route('posts.index')->with('status', __('blog.messages.deleted'));
    }

    public function publish(Post $post): RedirectResponse
    {
        $this->service->publish($post);

        return back()->with('status', __('blog.messages.published'));
    }

    public function unpublish(Post $post): RedirectResponse
    {
        $this->service->unpublish($post);

        return back()->with('status', __('blog.messages.unpublished'));
    }

    /**
     * Async search for the author select.
     */
    public function authorsSearch(Request $request): JsonResponse
    {
        return $this->searchResponse(paginator: $this->service->searchAuthors((string) $request->query('q', '')), resource: AuthorSearchResource::class);
    }

    /**
     * Async search for the series select.
     */
    public function seriesSearch(Request $request): JsonResponse
    {
        return $this->searchResponse(paginator: $this->service->searchSeries((string) $request->query('q', '')), resource: SeriesSearchResource::class);
    }

    /**
     * Async search for the categories select.
     */
    public function categoriesSearch(Request $request): JsonResponse
    {
        return $this->searchResponse(paginator: $this->service->searchCategories((string) $request->query('q', '')), resource: CategorySearchResource::class);
    }

    /**
     * Async search for the tags select.
     */
    public function tagsSearch(Request $request): JsonResponse
    {
        return $this->searchResponse(paginator: $this->service->searchTags((string) $request->query('q', '')), resource: TagSearchResource::class);
    }

    /**
     * The iframe address and the shape of a linked post for the form. Both are null when the address is not one post
     * of the network.
     */
    public function socialPreview(SocialPostPreviewRequest $request): JsonResponse
    {
        $payload = $request->validated();
        $network = SocialNetworkEnum::from($payload['network']);
        $embedUrl = $network->embedUrl($payload['url']);

        return response()->json([
            'embed_url' => $embedUrl,
            'format' => $embedUrl === null ? null : $network->format($payload['url']),
        ]);
    }

    /**
     * Redirects to a fresh signed preview link for one locale. The link expires after the configured minutes.
     */
    public function preview(Post $post, string $locale): RedirectResponse
    {
        $post->load('translations');

        abort_if($post->translationFor($locale) === null, HttpResponse::HTTP_NOT_FOUND);

        return redirect()->to(URL::temporarySignedRoute(
            'blog.preview.show',
            now()->addMinutes((int) config('modules.blog.preview.minutes')),
            ['post' => $post, 'locale' => $locale],
        ));
    }

    /**
     * The target of the "View online" button. A live post redirects to its public address. Any other post
     * redirects to its preview.
     */
    public function viewOnline(Post $post): RedirectResponse
    {
        $post->load('translations');

        $publicUrl = $post->publicUrl(LocaleEnum::default());

        abort_if($publicUrl === null, HttpResponse::HTTP_NOT_FOUND);

        if ($post->isLive(LocalDateFormatter::now())) {
            return redirect()->to($publicUrl);
        }

        return $this->preview($post, LocaleEnum::default());
    }

    /**
     * @return array<string, string>
     */
    protected function resourceAbilityMap(): array
    {
        return array_merge(parent::resourceAbilityMap(), [
            'publish' => 'publish',
            'unpublish' => 'publish',
            'preview' => 'update',
            'viewOnline' => 'update',
            'authorsSearch' => 'viewAny',
            'seriesSearch' => 'viewAny',
            'categoriesSearch' => 'viewAny',
            'tagsSearch' => 'viewAny',
            'socialPreview' => 'previewSocialPost',
        ]);
    }

    /**
     * @return list<string>
     */
    protected function resourceMethodsWithoutModels(): array
    {
        return array_merge(parent::resourceMethodsWithoutModels(), ['authorsSearch', 'seriesSearch', 'categoriesSearch', 'tagsSearch', 'socialPreview']);
    }

    /**
     * @return array<string, mixed>
     */
    private function formProps(?Post $post): array
    {
        return [
            'metaAutomatic' => $this->metaAutomatic($post),
            'metaStrings' => __('meta.form'),
            'locales' => $this->localeOptions(),
            'defaultLocale' => LocaleEnum::default(),
            'excerptMaxLength' => config('modules.blog.excerpt_max_length'),
            'codeField' => $this->codeField(),
            'socialPostsMax' => config('modules.blog.social_posts_max'),
            'socialNetworks' => array_map(fn (SocialNetworkEnum $network): array => [
                'value' => $network->value,
                'label' => $network->label(),
                'icon' => $network->icon(),
                'hostPattern' => $network->hostPattern(),
            ], SocialNetworkEnum::cases()),
        ];
    }

    /**
     * The revision named in the request. It must belong to this post, or the request gets a 404.
     */
    private function requestedRevision(Request $request, Post $post): ?PostRevision
    {
        if (! $request->filled('revision')) {
            return null;
        }

        $revision = $this->service->findRevision($post, $request->integer('revision'));

        abort_if($revision === null, HttpResponse::HTTP_NOT_FOUND);

        return $revision;
    }
}
