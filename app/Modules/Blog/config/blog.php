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
];
