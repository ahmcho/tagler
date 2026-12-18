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
     * The most related posts a post shows, and the most posts the RSS feed lists.
     */
    'public' => [
        'related_limit' => (int) env('BLOG_RELATED_LIMIT', 3),
        'feed_limit' => (int) env('BLOG_FEED_LIMIT', 20),
    ],
];
