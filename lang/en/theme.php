<?php

return [
    'errors' => [
        'unknown_theme' => 'The theme ":slug" is not installed or is not valid.',
        'setting_invalid' => 'Enter a valid value for ":label".',
        'source_in_use' => 'You cannot delete ":source". These sources use it: :sources.',
    ],
    'messages' => [
        'activated' => 'The theme ":name" is now active.',
        'settings_saved' => 'Theme settings saved.',
    ],
    'preview' => [
        'title' => 'Sample page title',
        'subtitle' => 'Sample subtitle',
        'body' => 'This is sample text. The preview uses the saved theme settings.',
        'child' => 'Sample child page :number',
        'post' => 'Sample post :number',
        'excerpt' => 'A short sample excerpt for the post list.',
        'author' => 'Sample Author',
        'bio' => 'A short sample biography.',
        'series' => 'Sample series',
    ],
    'fonts' => [
        'system' => 'System',
        'serif' => 'Serif',
        'mono' => 'Monospace',
    ],
    'history' => [
        'imported' => 'Imported',
        'activated' => 'Activated',
        'settings_updated' => 'Settings saved',
        'saved' => 'Saved',
        'deleted' => 'Deleted',
        'restored' => 'Restored',
        'installed' => 'Installed',
        'updated' => 'Updated',
    ],
    'warnings' => [
        'missing_cms_head' => 'This layout does not call {{ cms_head() }}. Its pages will have no search and sharing tags.',
    ],
    'default' => [
        'about_author' => 'About the author',
        'series' => 'Series',
        'previous' => 'Newer posts',
        'next' => 'Older posts',
        'empty' => 'No posts yet.',
        'read_more' => 'Read more',
        'by' => 'Author',
        'categories' => 'Categories',
        'tags' => 'Tags',
        'related' => 'Related posts',
        'previous_post' => 'Previous post',
        'next_post' => 'Next post',
    ],
];
