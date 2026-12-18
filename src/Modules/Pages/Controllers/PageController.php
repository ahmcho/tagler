<?php

namespace Tagler\Modules\Pages\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tagler\Modules\Pages\Concerns\HasPageFormValues;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Models\PageRevision;
use Tagler\Modules\Pages\Requests\PageRequest;
use Tagler\Modules\Pages\Resources\PageResource;
use Tagler\Modules\Pages\Services\Contracts\PageServiceContract;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Support\PublicThemeView;

class PageController extends Controller
{
    use HasPageFormValues;

    /** @var list<string> */
    private const array TRANSLATION_FIELDS = ['title', 'subtitle', 'slug', 'body', 'body_format'];

    public function __construct(
        private readonly PageServiceContract $service,
        private readonly ThemeServiceContract $themes,
    ) {
        $this->authorizeResource(Page::class, 'page');
    }

    public function index(PageRequest $request): Response
    {
        $paginator = $this->service->getAllPaginated(
            requestParser: $request->parser(),
            columns: ['*'],
            relations: ['translations'],
        );

        return Inertia::render('pages/index', [
            'pages' => [
                'data' => PageResource::collection($paginator->items())->resolve(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
            'filters' => (object) [...$request->filters(), ...$request->only(['sort', 'direction'])],
            'locales' => $this->localeOptions(),
            'defaultLocale' => LocaleEnum::default(),
            'status' => session('status'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('pages/create', [
            'model' => $this->formModel(null, $this->pageValues(null)),
            'parents' => $this->parentOptions(null),
            'layoutField' => $this->layoutField(),
            'metaAutomatic' => $this->metaAutomatic(null),
            'metaStrings' => __('meta.form'),
            'locales' => $this->localeOptions(),
            'defaultLocale' => LocaleEnum::default(),
        ]);
    }

    public function store(PageRequest $request): RedirectResponse
    {
        $this->service->create($request->payload());

        return redirect()->route('pages.index')->with('status', __('pages.messages.created'));
    }

    /**
     * With `?revision=` the form opens filled from that revision. Nothing is saved until the user clicks Save,
     * so the normal validation and the new revision apply.
     */
    public function edit(Request $request, Page $page): Response
    {
        $revision = $this->requestedRevision($request, $page);
        $page->load(['translations', 'seoMeta.ogImage', 'seoMeta.twitterImage']);

        return Inertia::render('pages/edit', [
            'model' => $this->formModel($page, $revision === null
                ? $this->pageValues($page)
                : $this->snapshotValues($revision->snapshot)),
            'parents' => $this->parentOptions($page),
            'layoutField' => $this->layoutField(),
            'metaAutomatic' => $this->metaAutomatic($page),
            'metaStrings' => __('meta.form'),
            'locales' => $this->localeOptions(),
            'defaultLocale' => LocaleEnum::default(),
            'revisions' => $this->revisionOptions($page),
            'loadedRevision' => $revision === null ? null : [
                'id' => $revision->id,
                'created_at' => $revision->created_at->format('Y-m-d H:i'),
            ],
        ]);
    }

    public function update(PageRequest $request, Page $page): RedirectResponse
    {
        $this->service->update($page, $request->payload());

        return redirect()->route('pages.index')->with('status', __('pages.messages.updated'));
    }

    public function destroy(Page $page): RedirectResponse
    {
        $this->service->delete($page);

        return redirect()->route('pages.index')->with('status', __('pages.messages.deleted'));
    }

    public function publish(Page $page): RedirectResponse
    {
        $this->service->publish($page);

        return back()->with('status', __('pages.messages.published'));
    }

    public function unpublish(Page $page): RedirectResponse
    {
        $this->service->unpublish($page);

        return back()->with('status', __('pages.messages.unpublished'));
    }

    /**
     * Redirects to a fresh signed preview link for one locale. The link expires after the configured minutes.
     */
    public function preview(Page $page, string $locale): RedirectResponse
    {
        $page->load('translations');

        abort_if($page->translationFor($locale) === null, HttpResponse::HTTP_NOT_FOUND);

        return redirect()->to(URL::temporarySignedRoute(
            'pages.preview.show',
            now()->addMinutes((int) config('modules.pages.preview.minutes')),
            ['page' => $page, 'locale' => $locale],
        ));
    }

    /**
     * The target of the "View online" button. A live page redirects to its public address. Any other page
     * redirects to its preview.
     */
    public function viewOnline(Page $page): RedirectResponse
    {
        $page->load('translations');

        $translation = $page->translationFor(LocaleEnum::default());

        abort_if($translation === null, HttpResponse::HTTP_NOT_FOUND);

        if ($page->isLive(now())) {
            return redirect()->to((string) $page->publicUrl(LocaleEnum::default()));
        }

        return $this->preview($page, LocaleEnum::default());
    }

    public function setHomepage(Page $page): RedirectResponse
    {
        $this->service->assignHomepage($page);

        return back()->with('status', __('pages.messages.homepage_assigned'));
    }

    /**
     * The custom actions use the same policy checks as the resource actions. The
     * `can` middleware runs before each method, so the methods do not check again.
     *
     * @return array<string, string>
     */
    protected function resourceAbilityMap(): array
    {
        return array_merge(parent::resourceAbilityMap(), [
            'publish' => 'publish',
            'unpublish' => 'publish',
            'setHomepage' => 'setHomepage',
            'preview' => 'update',
            'viewOnline' => 'update',
        ]);
    }

    /**
     * The revision named in the request. It must belong to this page, or the request gets a 404.
     */
    /**
     * The layout select: the active theme's layouts. The empty value uses the theme's default layout.
     *
     * @return array{label: string, default_label: string, options: list<string>}
     */
    private function layoutField(): array
    {
        $layouts = $this->themes->activeTheme()?->names(ThemeSourceTypeEnum::Layout) ?? [];
        sort($layouts);

        return [
            'label' => __('pages.form.layout'),
            'default_label' => __('pages.form.layout_default', ['layout' => PublicThemeView::DEFAULT_LAYOUT]),
            'options' => $layouts,
        ];
    }

    private function requestedRevision(Request $request, Page $page): ?PageRevision
    {
        if (! $request->filled('revision')) {
            return null;
        }

        $revision = $this->service->findRevision($page, $request->integer('revision'));

        abort_if($revision === null, HttpResponse::HTTP_NOT_FOUND);

        return $revision;
    }

    /**
     * @return array<int, array{id: int, created_at: string, user: string|null}>
     */
    private function revisionOptions(Page $page): array
    {
        return $this->service->revisions($page)
            ->map(fn (PageRevision $revision): array => [
                'id' => $revision->id,
                'created_at' => $revision->created_at->format('Y-m-d H:i'),
                'user' => $revision->user?->name,
            ])
            ->values()
            ->all();
    }
}
