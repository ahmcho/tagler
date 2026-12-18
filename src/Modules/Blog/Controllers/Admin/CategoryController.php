<?php

namespace Tagler\Modules\Blog\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Requests\CategoryRequest;
use Tagler\Modules\Blog\Resources\CategoryResource;
use Tagler\Modules\Blog\Services\Contracts\CategoryServiceContract;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Translation\Concerns\HasLocalization;

class CategoryController extends Controller
{
    use HasLocalization;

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
            'model' => ['id' => null, 'translations' => $this->translationValues(null, ['name', 'slug'])],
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
            'model' => ['id' => $category->id, 'translations' => $this->translationValues($category, ['name', 'slug'])],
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
}
