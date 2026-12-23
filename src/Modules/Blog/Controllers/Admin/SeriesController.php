<?php

namespace Tagler\Modules\Blog\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Series;
use Tagler\Modules\Blog\Requests\SeriesReorderRequest;
use Tagler\Modules\Blog\Requests\SeriesRequest;
use Tagler\Modules\Blog\Resources\SeriesPartResource;
use Tagler\Modules\Blog\Resources\SeriesResource;
use Tagler\Modules\Blog\Services\Contracts\SeriesServiceContract;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Settings\Support\LocalDateFormatter;
use Tagler\Modules\Translation\Concerns\HasLocalization;

class SeriesController extends Controller
{
    use HasLocalization;

    public function __construct(
        private readonly SeriesServiceContract $service,
    ) {
        $this->authorizeResource(Series::class, 'series');
    }

    public function index(SeriesRequest $request): Response
    {
        $paginator = $this->service->getAllPaginated(
            requestParser: $request->parser(),
            columns: ['*'],
            relations: ['translations'],
        );

        return Inertia::render('series/index', [
            'series' => [
                'data' => SeriesResource::collection($paginator->items())->resolve(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
            'filters' => (object) [...$request->filters(), ...$request->only(['sort', 'direction'])],
            'status' => session('status'),
            'locales' => $this->localeOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('series/create', [
            'model' => ['id' => null, 'translations' => $this->translationValues(null, ['title'])],
            'locales' => $this->localeOptions(),
            'defaultLocale' => LocaleEnum::default(),
        ]);
    }

    public function store(SeriesRequest $request): RedirectResponse
    {
        $series = $this->service->create($request->validated());

        return redirect()->route('series.edit', $series)->with('status', __('blog.messages.series_created'));
    }

    public function edit(Series $series): Response
    {
        $series->load('translations');
        $now = LocalDateFormatter::now();

        return Inertia::render('series/edit', [
            'model' => ['id' => $series->id, 'translations' => $this->translationValues($series, ['title'])],
            'parts' => $this->service->parts($series)
                ->map(fn (Post $post): array => SeriesPartResource::make($post, $now)->resolve())
                ->values()
                ->all(),
            'status' => session('status'),
            'locales' => $this->localeOptions(),
            'defaultLocale' => LocaleEnum::default(),
        ]);
    }

    public function update(SeriesRequest $request, Series $series): RedirectResponse
    {
        $this->service->update($series, $request->validated());

        return redirect()->route('series.index')->with('status', __('blog.messages.series_updated'));
    }

    public function destroy(Series $series): RedirectResponse
    {
        $this->service->delete($series);

        return redirect()->route('series.index')->with('status', __('blog.messages.series_deleted'));
    }

    /**
     * Saves the order of every part in one request.
     */
    public function reorder(SeriesReorderRequest $request, Series $series): RedirectResponse
    {
        $payload = $request->validated();

        $this->service->reorder($series, array_values(array_map(intval(...), $payload['ids'])));

        return back()->with('status', __('blog.messages.series_reordered'));
    }

    /**
     * @return array<string, string>
     */
    protected function resourceAbilityMap(): array
    {
        return array_merge(parent::resourceAbilityMap(), ['reorder' => 'update']);
    }
}
