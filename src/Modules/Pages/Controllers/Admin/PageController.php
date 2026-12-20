<?php

namespace Tagler\Modules\Pages\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use Tagler\Modules\Meta\Resources\SeoMetaFormResource;
use Tagler\Modules\Meta\Rules\SocialImageRule;
use Tagler\Modules\Meta\Services\SeoMetaResolver;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Pages\Enums\PageStatusEnum;
use Tagler\Modules\Pages\Models\Page;
use Tagler\Modules\Pages\Models\PageRevision;
use Tagler\Modules\Pages\Requests\PageRequest;
use Tagler\Modules\Pages\Resources\PageParentOptionResource;
use Tagler\Modules\Pages\Resources\PageResource;
use Tagler\Modules\Pages\Resources\PageRevisionResource;
use Tagler\Modules\Pages\Services\Contracts\PageServiceContract;
use Tagler\Modules\Pages\Support\PageCode\PageCodeRunner;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Support\PublicThemeView;
use Tagler\Modules\Translation\Concerns\HasLocalization;

class PageController extends Controller
{
    use HasLocalization;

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
            'codeField' => $this->codeField(),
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
            'codeField' => $this->codeField(),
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

    /**
     * The code section editor, or null when code sections are off or the user may not edit them.
     *
     * @return array{label: string, help: string}|null
     */
    private function codeField(): ?array
    {
        if (! PageCodeRunner::isEnabled() || ! (bool) auth()->user()?->can('editCode', Page::class)) {
            return null;
        }

        return [
            'label' => __('pages.form.code'),
            'help' => __('pages.form.code_help'),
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
        return PageRevisionResource::collection($this->service->revisions($page)->values())->resolve();
    }

    /**
     * The form values of a saved page.
     *
     * @return array{parent_id: int|null, status: PageStatusEnum, publish_date: string|null, publish_time: string|null, layout: string, code: string, translations: array<string, array<string, mixed>|null>}
     */
    private function pageValues(?Page $page): array
    {
        return [
            'parent_id' => $page?->parent_id,
            'status' => $page->status ?? PageStatusEnum::Draft,
            'publish_date' => $page?->publish_date?->format('Y-m-d'),
            'publish_time' => $page?->publish_time,
            'layout' => $page->layout ?? '',
            'code' => $page->code ?? '',
            'translations' => collect(LocaleEnum::codes())
                ->mapWithKeys(fn (string $locale): array => [$locale => $page?->translationFor($locale) === null ? null : Arr::only($page->translationFor($locale)->values, self::TRANSLATION_FIELDS)])
                ->all(),
        ];
    }

    /**
     * The form values stored in a revision, in the same shape as `pageValues()`.
     *
     * @param  array<string, mixed>  $snapshot
     * @return array{parent_id: int|null, status: PageStatusEnum, publish_date: string|null, publish_time: string|null, layout: string, code: string, translations: array<string, array<string, mixed>|null>}
     */
    private function snapshotValues(array $snapshot): array
    {
        return [
            'parent_id' => $snapshot['parent_id'] ?? null,
            'status' => PageStatusEnum::tryFrom((string) ($snapshot['status'] ?? '')) ?? PageStatusEnum::Draft,
            'publish_date' => $snapshot['publish_date'] ?? null,
            'publish_time' => $snapshot['publish_time'] ?? null,
            // Revisions saved before the theme_layout toggle was removed: "off" is now the `blank` layout.
            'layout' => ($snapshot['theme_layout'] ?? true) === false ? 'blank' : (string) ($snapshot['layout'] ?? ''),
            'code' => (string) ($snapshot['code'] ?? ''),
            'translations' => $snapshot['translations'] ?? [],
        ];
    }

    /**
     * The form model. Every supported locale gets an entry, blank when the page has no translation there. Meta comes
     * from the revision when it holds meta, else it is the saved meta. Older revisions hold no meta.
     *
     * @param  array{parent_id: int|null, status: PageStatusEnum, publish_date: string|null, publish_time: string|null, layout: string, code: string, translations: array<string, array<string, mixed>|null>}  $values
     * @return array<string, mixed>
     */
    private function formModel(?Page $page, array $values): array
    {
        $translations = [];

        foreach (LocaleEnum::codes() as $locale) {
            $translations[$locale] = [
                ...$this->formTranslation($values['translations'][$locale] ?? null),
                'meta' => is_array($values['translations'][$locale]['meta'] ?? null)
                    ? $this->revisionMeta($values['translations'][$locale]['meta'])
                    : SeoMetaFormResource::make($page?->seoMetaFor($locale))->resolve(),
            ];
        }

        return [
            'id' => $page?->id,
            'parent_id' => $values['parent_id'],
            'status' => $values['status'],
            'publish_date' => $values['publish_date'],
            'publish_time' => $values['publish_time'],
            'layout' => $values['layout'],
            // The code may hold secrets, so only a user who may edit it receives it.
            'code' => $this->codeField() === null ? null : $values['code'],
            'translations' => $translations,
        ];
    }

    /**
     * One locale's meta from a revision, in the form shape. An image that can no longer be shared becomes null, as
     * `SeoMetaFormResource` does for saved meta, so a save does not fail on a field the user did not touch.
     *
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    private function revisionMeta(array $meta): array
    {
        $values = [...SeoMetaFormResource::make(null)->resolve(), ...$meta];
        $media = app(MediaRepositoryContract::class);

        foreach (['og_image', 'twitter_image'] as $field) {
            if (filled($values[$field]) && ! SocialImageRule::accepts($media->findByUuid((string) $values[$field]))) {
                $values[$field] = null;
            }
        }

        return $values;
    }

    /**
     * One locale's form fields. A field the translation does not hold gets its blank value.
     *
     * @param  array<string, mixed>|null  $translation
     * @return array<string, mixed>
     */
    private function formTranslation(?array $translation): array
    {
        $fields = [];

        foreach ($this->blankTranslationFields() as $field => $blankValue) {
            $fields[$field] = $translation[$field] ?? $blankValue;
        }

        return $fields;
    }

    /**
     * The form field names of a translation, each with the value shown when the page has none.
     *
     * @return array<string, mixed>
     */
    private function blankTranslationFields(): array
    {
        return [
            'title' => '',
            'subtitle' => '',
            'slug' => '',
            'body' => '',
            'body_format' => BodyFormatEnum::Html,
        ];
    }

    /**
     * The automatic meta values of each locale, which the form shows for fields the user has not changed.
     *
     * @return array<string, array<string, mixed>>
     */
    private function metaAutomatic(?Page $page): array
    {
        $resolver = app(SeoMetaResolver::class);

        return collect(LocaleEnum::codes())
            ->mapWithKeys(fn (string $locale): array => [$locale => $resolver->automatic($page, $locale)])
            ->all();
    }

    /**
     * Pages that can be chosen as a parent, named by their default-locale title. A page never lists itself.
     *
     * @return array<int, array<string, mixed>> the shape of `PageParentOptionResource`
     */
    private function parentOptions(?Page $page): array
    {
        return Page::query()
            ->with('translations')
            ->when($page, fn ($query, Page $current) => $query->whereKeyNot($current->id))
            ->get()
            ->map(fn (Page $candidate): array => PageParentOptionResource::make($candidate)->resolve())
            ->values()
            ->all();
    }
}
