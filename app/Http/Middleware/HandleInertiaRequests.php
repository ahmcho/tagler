<?php

namespace App\Http\Middleware;

use App\Modules\Auth\Support\AbilityRegistry;
use App\Modules\Settings\Enums\SettingKeyEnum;
use App\Modules\Settings\Enums\TimeFormatVariantEnum;
use App\Modules\Settings\Support\LocalDateFormatter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => setting(SettingKeyEnum::AppName),
            'favicon' => setting(SettingKeyEnum::Favicon),
            'timeHourCycle' => TimeFormatVariantEnum::tryFrom(setting()->string(SettingKeyEnum::TimeFormat))?->hourCycle() ?? 12,
            'dateFormat' => setting()->string(SettingKeyEnum::DateFormat),
            'dateTimeFormat' => setting()->string(SettingKeyEnum::DateTimeFormat),
            'timezone' => LocalDateFormatter::timezone(),
            'auth' => [
                'user' => $request->user()?->withoutRelations(),
                'permissions' => $request->user()?->getAllPermissions()->pluck('name')->sort()->values()->all() ?? [],
            ],
            'can' => fn (): array => app(AbilityRegistry::class)->resolveFor($request->user()),
            ...(SetAdminLocale::isAdminRequest($request) ? $this->adminLocaleProps($request) : []),
        ];
    }

    /**
     * The admin UI strings and languages. The public site gets none of them.
     *
     * @return array<string, mixed>
     */
    private function adminLocaleProps(Request $request): array
    {
        return [
            // Sent once per locale and kept by the browser between visits. The translation pages send it again, so an edit there shows at once.
            'translations' => Inertia::once(fn (): array => app('translation.loader')->load(app()->getLocale(), 'translations'))
                ->as('translations:'.app()->getLocale())
                ->fresh($request->routeIs('translations.*')),
            'locale' => app()->getLocale(),
            'supportedLocales' => array_map(fn (array $locale): array => [
                'code' => $locale['code'],
                'name' => $locale['name'],
                'country' => config("modules.pages.locale_countries.{$locale['code']}"),
            ], config('app.supported_locales', [])),
        ];
    }
}
