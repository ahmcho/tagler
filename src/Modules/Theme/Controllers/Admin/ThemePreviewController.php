<?php

namespace Tagler\Modules\Theme\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Tagler\Modules\Theme\Contracts\ThemeServiceContract;
use Tagler\Modules\Theme\Enums\ThemeSourceTypeEnum;
use Tagler\Modules\Theme\Requests\ThemePreviewRequest;
use Tagler\Modules\Theme\Support\PublicThemeView;

/**
 * Starts and ends a theme preview. The preview lives in the session, so the admin browses the real public site with
 * the previewed theme and its unsaved sources; see PublicThemeView. Visitors keep the active theme.
 */
class ThemePreviewController extends Controller
{
    public function __construct(private readonly ThemeServiceContract $themes) {}

    /**
     * Previews the saved state of any installed theme, from the homepage.
     */
    public function show(Request $request, string $slug): RedirectResponse
    {
        $this->themes->findOrFail($slug);

        $request->session()->put(PublicThemeView::PREVIEW_SESSION_KEY, ['slug' => $slug, 'sources' => []]);

        return redirect()->route('home');
    }

    /**
     * Previews the editor's unsaved body of one source. A content block sends the body of every locale. The editor
     * opens the returned address in a new tab.
     */
    public function source(ThemePreviewRequest $request, string $slug, string $type, string $name): JsonResponse
    {
        $this->themes->findOrFail($slug);

        $payload = $request->validated();
        $bodies = $type === ThemeSourceTypeEnum::Content->value ? $payload['bodies'] : ['' => $payload['body'] ?? ''];
        $sources = [];

        foreach ($bodies as $locale => $body) {
            $sources[] = ['type' => $type, 'name' => $name, 'locale' => $locale === '' ? null : (string) $locale, 'body' => (string) $body];
        }

        $request->session()->put(PublicThemeView::PREVIEW_SESSION_KEY, ['slug' => $slug, 'sources' => $sources]);

        return response()->json(['url' => $payload['url']]);
    }

    /**
     * Ends the preview and shows the same page with the active theme.
     */
    public function exit(Request $request): RedirectResponse
    {
        $request->session()->forget(PublicThemeView::PREVIEW_SESSION_KEY);

        return redirect()->back(fallback: route('home'));
    }
}
