<?php

namespace Tagler\Modules\Notifications\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Media\Enums\HttpHeaderEnum;
use Tagler\Modules\Media\Enums\HttpHeaderValueEnum;
use Tagler\Modules\Meta\Services\SeoMetaResolver;
use Tagler\Modules\Pages\Resources\PublicPageResource;
use Tagler\Modules\Theme\Support\PublicThemeView;

/**
 * A small page of the active theme for the links in the emails and for the form without JavaScript: a title, a text and an optional button that posts to
 * the same address. Links only show the button, because mail scanners open every link of an email.
 */
final readonly class SubscriptionPage
{
    public function __construct(
        private PublicThemeView $view,
        private SeoMetaResolver $seo,
    ) {}

    /**
     * @param  string  $key  The texts under `notifications.public.{key}`: `title`, `text` and, with a button, `button`
     */
    public function respond(Request $request, string $key, bool $withButton = false, int $status = Response::HTTP_OK): Response
    {
        $locale = app()->getLocale();
        $title = __("notifications.public.{$key}.title");

        $response = $this->view->respond($request, 'page', [
            'page' => [
                'locale' => $locale,
                'title' => $title,
                'subtitle' => null,
                'path' => '',
                'layout' => null,
                'seo' => Arr::except($this->seo->fallback($title), 'canonical_url'),
                'canonical_url' => null,
                'alternates' => [],
                'og_locale' => PublicPageResource::ogLocaleFor($locale),
            ],
            'body' => view('notifications.page', [
                'text' => __("notifications.public.{$key}.text"),
                'button' => $withButton ? __("notifications.public.{$key}.button") : null,
                'action' => $request->getRequestUri(),
                // The browser itself must forget its subscription too.
                'script' => $key === 'unsubscribed' ? SubscribeForm::scriptUrl() : null,
            ])->render(),
            'children' => [],
        ], $status);

        $response->headers->set(HttpHeaderEnum::XRobotsTag->value, HttpHeaderValueEnum::NoIndexNoFollow->value);

        return $response;
    }
}
