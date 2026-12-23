<?php

namespace Tagler\Modules\Blog\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Tagler\Crud\Exceptions\ModelHasRelationsException;
use Tagler\Modules\Auth\Concerns\RendersSearchResults;
use Tagler\Modules\Blog\Models\Category;
use Tagler\Modules\Blog\Requests\CategoryReorderRequest;
use Tagler\Modules\Blog\Requests\CategoryRequest;
use Tagler\Modules\Blog\Resources\CategoryResource;
use Tagler\Modules\Blog\Resources\CategorySearchResource;
use Tagler\Modules\Blog\Resources\TermOptionResource;
use Tagler\Modules\Blog\Services\Contracts\CategoryServiceContract;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Translation\Concerns\HasLocalization;

class CategoryController extends Controller
{
    use HasLocalization, RendersSearchResults;

    public function __construct(
        private readonly CategoryServiceContract $service,
    ) {
        $this->authorizeResource(Category::class, 'category');
    }

    public function index(CategoryRequest $request): Response
    {
        $payload = $request->validated();
        $categories = $this->service->tree((string) ($payload['name'] ?? ''));

        return Inertia::render('categories/index', [
            'categories' => [
                'data' => CategoryResource::collection($categories)->resolve(),
                'current_page' => 1,
                'last_page' => 1,
                'total' => $categories->count(),
            ],
            'filters' => (object) $request->filters(),
            'status' => session('status'),
            'locales' => $this->localeOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('categories/create', [
            'model' => ['id' => null, 'parent' => null, 'translations' => $this->translationValues(null, ['name', 'slug'])],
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
        $category->load(['translations', 'parent.translations', 'parent.ancestors.translations']);

        return Inertia::render('categories/edit', [
            'model' => [
                'id' => $category->id,
                'parent' => $category->parent === null ? null : TermOptionResource::make($category->parent)->resolve(),
                'translations' => $this->translationValues($category, ['name', 'slug']),
            ],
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
        try {
            $this->service->delete($category);
        } catch (ModelHasRelationsException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        }

        return redirect()->route('categories.index')->with('status', __('blog.messages.category_deleted'));
    }

    /**
     * Saves the order and the parents of every category in one request.
     */
    public function reorder(CategoryReorderRequest $request): RedirectResponse
    {
        $this->service->reorder($request->nodes());

        return back()->with('status', __('blog.messages.categories_reordered'));
    }

    /**
     * Async search for the parent select. `category` names the edited category, whose own branch is left out.
     */
    public function parentSearch(Request $request): JsonResponse
    {
        $category = $request->filled('category') ? $this->service->findById($request->integer('category')) : null;
        assert($category === null || $category instanceof Category);

        return $this->searchResponse(
            paginator: $this->service->searchParents((string) $request->query('q', ''), $category),
            resource: CategorySearchResource::class,
        );
    }

    /**
     * @return array<string, string>
     */
    protected function resourceAbilityMap(): array
    {
        return array_merge(parent::resourceAbilityMap(), ['reorder' => 'reorder', 'parentSearch' => 'viewAny']);
    }

    /**
     * @return list<string>
     */
    protected function resourceMethodsWithoutModels(): array
    {
        return array_merge(parent::resourceMethodsWithoutModels(), ['reorder', 'parentSearch']);
    }
}
