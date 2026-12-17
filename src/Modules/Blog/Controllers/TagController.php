<?php

namespace Tagler\Modules\Blog\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Tagler\Modules\Blog\Models\Tag;
use Tagler\Modules\Blog\Requests\TagRequest;
use Tagler\Modules\Blog\Resources\TagResource;
use Tagler\Modules\Blog\Services\Contracts\TagServiceContract;
use Tagler\Modules\Pages\Enums\LocaleEnum;

class TagController extends Controller
{
    public function __construct(
        private readonly TagServiceContract $service,
    ) {
        $this->authorizeResource(Tag::class, 'tag');
    }

    public function index(TagRequest $request): Response
    {
        $paginator = $this->service->getAllPaginated(
            requestParser: $request->parser(),
            columns: ['id', 'updated_at'],
            relations: ['translations'],
        );

        return Inertia::render('tags/index', [
            'tags' => [
                'data' => TagResource::collection($paginator->items())->resolve(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
            'filters' => (object) [...$request->filters(), ...$request->only(['sort', 'direction'])],
            'locales' => $this->localeOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('tags/create', [
            'model' => ['id' => null, 'translations' => $this->namesAndSlugs(null)],
            'locales' => $this->localeOptions(),
            'defaultLocale' => LocaleEnum::default(),
        ]);
    }

    public function store(TagRequest $request): RedirectResponse
    {
        $payload = $request->validated();
        $this->service->create($payload);

        return redirect()->route('tags.index')->with('status', __('blog.messages.tag_created'));
    }

    public function edit(Tag $tag): Response
    {
        $tag->load('translations');

        return Inertia::render('tags/edit', [
            'model' => ['id' => $tag->id, 'translations' => $this->namesAndSlugs($tag)],
            'locales' => $this->localeOptions(),
            'defaultLocale' => LocaleEnum::default(),
        ]);
    }

    public function update(TagRequest $request, Tag $tag): RedirectResponse
    {
        $payload = $request->validated();
        $this->service->update($tag, $payload);

        return redirect()->route('tags.index')->with('status', __('blog.messages.tag_updated'));
    }

    public function destroy(Tag $tag): RedirectResponse
    {
        $this->service->delete($tag);

        return redirect()->route('tags.index')->with('status', __('blog.messages.tag_deleted'));
    }

    /**
     * Every supported locale gets a name and a slug, blank when the tag has none there.
     *
     * @return array<string, array{name: string, slug: string}>
     */
    private function namesAndSlugs(?Tag $tag): array
    {
        return collect(LocaleEnum::codes())
            ->mapWithKeys(fn (string $locale): array => [$locale => [
                'name' => $tag?->translationFor($locale)?->name ?? '',
                'slug' => $tag?->translationFor($locale)?->slug ?? '',
            ]])
            ->all();
    }

    /**
     * @return array<int, array{code: string, name: string, country: string|null}>
     */
    private function localeOptions(): array
    {
        return array_map(
            fn (array $locale): array => [
                'code' => $locale['code'],
                'name' => $locale['name'],
                'country' => config("modules.pages.locale_countries.{$locale['code']}"),
            ],
            config('app.supported_locales', []),
        );
    }
}
