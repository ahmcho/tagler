<?php

return [
    /*
     * First path segments that a page may never use. Admin routes live under
     * /admin, and these names belong to the application and the web server.
     * `blog` is the Blog module's list at /{locale}/blog (modules.blog.path).
     */
    'reserved_paths' => ['admin', 'api', 'storage', 'build', 'up', 'livewire', 'sanctum', 'broadcasting', 'blog'],

    /*
     * Maximum number of segments in a page path, for example a/b/c is three.
     */
    'max_depth' => 10,

    /*
     * Flag country code for each locale, shown next to the language in the admin.
     */
    'locale_countries' => [
        'az' => 'AZ',
        'en' => 'GB',
        'ru' => 'RU',
    ],

    /*
     * Child pages listed under a page, sorted by title.
     */
    'children' => [
        'limit' => 20,
    ],

    /*
     * Revisions kept for each page. Each explicit save adds one. The oldest are deleted first.
     */
    'revisions' => [
        'keep' => (int) env('PAGES_REVISIONS_KEEP', 50),
    ],

    /*
     * Preview links. Each one works for the given number of minutes.
     */
    'preview' => [
        'minutes' => (int) env('PAGES_PREVIEW_MINUTES', 30),
    ],

    /*
     * The PHP code section of pages and posts. It runs on the server with full access, so it is off until enabled,
     * and only users with the `pages.code` or `blog.code` permission can edit it. `path` holds the compiled code
     * files. `handler_rate_limit` is the number of POSTs to on{Event}() handlers one visitor may send to one page
     * (one path, so each locale counts on its own) per minute.
     */
    'code' => [
        'enabled' => (bool) env('PAGES_CODE_ENABLED', false),
        'path' => storage_path('framework/page-code'),
        'handler_rate_limit' => (int) env('PAGES_CODE_HANDLER_RATE_LIMIT', 60),
    ],
];
