<?php

return [
    /*
     * The first path segment of the public blog, for example /en/blog. Pages may not use it.
     */
    'path' => 'blog',

    /*
     * Revisions kept for each post. Each explicit save adds one. The oldest are deleted first.
     */
    'revisions' => [
        'keep' => (int) env('BLOG_REVISIONS_KEEP', 50),
    ],

    /*
     * Preview links. Each one works for the given number of minutes.
     */
    'preview' => [
        'minutes' => (int) env('BLOG_PREVIEW_MINUTES', 30),
    ],

    /*
     * Lowercase letters and digits in groups joined by single hyphens. Category, tag and post slugs must match.
     */
    'slug_pattern' => '/^[a-z0-9]+(?:-[a-z0-9]+)*$/',

    /*
     * The most characters a post excerpt may have.
     */
    'excerpt_max_length' => (int) env('BLOG_EXCERPT_MAX_LENGTH', 500),

    /*
     * The most linked social media posts a post may have.
     */
    'social_posts_max' => 10,

    /*
     * The most related posts a post shows, and the most posts the RSS feed lists.
     */
    'public' => [
        'related_limit' => (int) env('BLOG_RELATED_LIMIT', 3),
        'feed_limit' => (int) env('BLOG_FEED_LIMIT', 20),
    ],

    /*
     * The import from an old site. The cache store holds the progress. It must be shared by the app and the import
     * worker, and it must not use the main database, because the import runs in one long transaction there. SQLite
     * databases of old sites go in `sqlite_path`. The timeout is in seconds for each image.
     */
    'import' => [
        'cache_store' => env('BLOG_IMPORT_CACHE_STORE', 'file'),
        'sqlite_path' => storage_path('app/private/blog-import'),
        'temporary_path' => storage_path('app/private/blog-import-runs'),
        'image_timeout' => (int) env('BLOG_IMPORT_IMAGE_TIMEOUT', 20),

        /*
         * The largest dump the dialog accepts, and the largest size after it is unpacked. The server for the dumps
         * is in the connections `october_connection` and `wordpress_connection`.
         */
        'dump' => [
            'max_megabytes' => (int) env('BLOG_IMPORT_DUMP_MAX_MEGABYTES', 2048),
            'max_unpacked_megabytes' => (int) env('BLOG_IMPORT_DUMP_MAX_UNPACKED_MEGABYTES', 10240),
        ],
    ],
];
