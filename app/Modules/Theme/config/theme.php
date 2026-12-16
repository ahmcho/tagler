<?php

return [
    /*
     * Folder that holds the bundled theme packages. `tagler:theme:install {slug}` reads `{path}/{slug}`.
     */
    'path' => app_path('Modules/Theme/themes'),

    /*
     * The Tagler version this CMS release provides. A theme's `requires.tagler` major version must match it.
     */
    'tagler_version' => '1.0.0',

    /*
     * How many revisions each theme source keeps. Older ones are deleted on save.
     */
    'revisions' => [
        'keep' => 20,
    ],
];
