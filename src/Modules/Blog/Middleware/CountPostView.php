<?php

namespace Tagler\Modules\Blog\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Tagler\Modules\Blog\Repositories\Contracts\PostRepositoryContract;

/**
 * Counts a view of a public post after the response is sent. Bots, logged-in users and a repeat view in the same
 * session do not count. The session is marked during the request, because the session is saved before
 * `terminate()` runs; only the database write waits until after the response.
 */
class CountPostView
{
    /** The controller puts the id of the post it served here. */
    public const string POST_ATTRIBUTE = 'blog.viewed_post_id';

    private const string SESSION_KEY = 'blog.viewed_posts';

    private const string COUNT_ATTRIBUTE = 'blog.count_view';

    /** ponytail: a user-agent pattern only; a bot that hides its name still counts. */
    private const string BOT_PATTERN = '/bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|headless|lighthouse|curl|wget|python|http-client/i';

    public function __construct(private readonly PostRepositoryContract $posts) {}

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $postId = $request->attributes->get(self::POST_ATTRIBUTE);

        if (! is_int($postId) || ! $response->isSuccessful() || ! $this->countsAsVisitor($request)) {
            return $response;
        }

        $viewed = (array) $request->session()->get(self::SESSION_KEY, []);

        if (! in_array($postId, $viewed, true)) {
            $request->session()->put(self::SESSION_KEY, [...$viewed, $postId]);
            $request->attributes->set(self::COUNT_ATTRIBUTE, true);
        }

        return $response;
    }

    public function terminate(Request $request, Response $response): void
    {
        if ($request->attributes->get(self::COUNT_ATTRIBUTE) === true) {
            $this->posts->incrementViews((int) $request->attributes->get(self::POST_ATTRIBUTE));
        }
    }

    private function countsAsVisitor(Request $request): bool
    {
        $userAgent = (string) $request->userAgent();

        return $request->user() === null
            && $request->hasSession()
            && $userAgent !== ''
            && preg_match(self::BOT_PATTERN, $userAgent) !== 1;
    }
}
