<?php

namespace Tagler\Modules\Blog\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Requests\CategoryRequest;
use Tagler\Modules\Blog\Resources\CategoryResource;
use Tagler\Modules\Blog\Services\Contracts\CategoryServiceContract;
use Tagler\Modules\Pages\Enums\LocaleEnum;

class CategoryController extends Controller
{
    public function __construct(
        private readonly CategoryServiceContract $service,
    ) {
        $this->authorizeResource(Category::class, 'category');
    }

    public function index(CategoryRequest $request): Response
    {
        $paginator = $this->service->getAllPaginated(
            requestParser: $request->parser(),
            columns: ['id', 'updated_at'],
            relations: ['translations'],
        );

        return Inertia::render('categories/index', [
            'categories' => [
                'data' => CategoryResource::collection($paginator->items())->resolve(),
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
        return Inertia::render('categories/create', [
            'model' => ['id' => null, 'translations' => $this->namesAndSlugs(null)],
            'locales' => $this->localeOptions(),
            'defaultLocale' => LocaleEnum::default(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $payload = $request->validated();
        $this->service->create($payload);

        return redirect()->route('categories.index')->with('status', __('blog.messages.category_created'));
    }

    public function edit(Category $category): Response
    {
        $category->load('translations');

        return Inertia::render('categories/edit', [
            'model' => ['id' => $category->id, 'translations' => $this->namesAndSlugs($category)],
            'locales' => $this->localeOptions(),
            'defaultLocale' => LocaleEnum::default(),
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $payload = $request->validated();
        $this->service->update($category, $payload);

        return redirect()->route('categories.index')->with('status', __('blog.messages.category_updated'));
    }

    public function destroy(Category $category): RedirectResponse
    {
        $this->service->delete($category);

        return redirect()->route('categories.index')->with('status', __('blog.messages.category_deleted'));
    }

    /**
     * Every supported locale gets a name and a slug, blank when the category has none there.
     *
     * @return array<string, array{name: string, slug: string}>
     */
    private function namesAndSlugs(?Category $category): array
    {
        return collect(LocaleEnum::codes())
            ->mapWithKeys(fn (string $locale): array => [$locale => [
                'name' => $category?->translationFor($locale)?->name ?? '',
                'slug' => $category?->translationFor($locale)?->slug ?? '',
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
