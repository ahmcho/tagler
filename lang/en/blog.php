<?php

return [
    'fields' => [
        'cover' => 'Cover image',
    ],

    'errors' => [
        'publish_in_past' => 'Scheduled posts need a publish date and time in the future.',
        'unsupported_locale' => 'The locale :locale is not supported.',
        'locale_needs_title_and_slug' => 'The :locale version needs a title and a slug, or it must be left empty.',
        'invalid_slug' => 'Use lowercase letters, numbers and single hyphens.',
        'slug_taken' => 'The slug :slug is already used by another post.',
    ],

    'messages' => [
        'created' => 'Post created.',
        'updated' => 'Post updated.',
        'deleted' => 'Post deleted.',
        'published' => 'Post published.',
        'unpublished' => 'Post unpublished.',
    ],
];
