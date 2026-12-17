<?php

namespace Tagler\Modules\Blog\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Blog\Models\Series;
use Tagler\Modules\Blog\Requests\SeriesReorderRequest;
use Tagler\Modules\Blog\Requests\SeriesRequest;
use Tagler\Modules\Blog\Resources\SeriesResource;
use Tagler\Modules\Blog\Services\Contracts\SeriesServiceContract;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

class SeriesController extends Controller
{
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
            'locales' => $this->localeOptions(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('series/create', [
            'model' => ['id' => null, 'translations' => $this->titles(null)],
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
            'model' => ['id' => $series->id, 'translations' => $this->titles($series)],
            'parts' => $this->service->parts($series)
                ->map(fn (Post $post): array => [
                    'id' => $post->id,
                    'title' => $post->translationFor(LocaleEnum::default())?->title ?? '#'.$post->id,
                    'position' => $post->series_position,
                    'status' => $post->status,
                    'is_live' => $post->isLive($now),
                    'publish_date' => $post->publish_date ? LocalDateFormatter::dateTime($post->publishAt()) : null,
                ])
                ->values()
                ->all(),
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
        $this->service->reorder($series, array_map(intval(...), $request->validated('ids')));

        return back()->with('status', __('blog.messages.series_reordered'));
    }

    /**
     * @return array<string, string>
     */
    protected function resourceAbilityMap(): array
    {
        return array_merge(parent::resourceAbilityMap(), ['reorder' => 'update']);
    }

    /**
     * Every supported locale gets a title, blank when the series has none there.
     *
     * @return array<string, array{title: string}>
     */
    private function titles(?Series $series): array
    {
        return collect(LocaleEnum::codes())
            ->mapWithKeys(fn (string $locale): array => [$locale => ['title' => $series?->translationFor($locale)?->title ?? '']])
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
