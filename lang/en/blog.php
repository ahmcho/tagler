<?php

return [
    'fields' => [
        'cover' => 'Cover image',
        'name' => 'name (:locale)',
        'slug' => 'URL slug (:locale)',
        'title' => 'title (:locale)',
    ],

    'errors' => [
        'publish_in_past' => 'Scheduled posts need a publish date and time in the future.',
        'unsupported_locale' => 'The locale :locale is not supported.',
        'locale_needs_title_and_slug' => 'The :locale version needs a title and a slug, or it must be left empty.',
        'invalid_slug' => 'Use lowercase letters, numbers and single hyphens.',
        'slug_taken' => 'The slug :slug is already used by another post.',
        'reorder_mismatch' => 'The order must list every part of the series once. Reload the page and try again.',
        'term_needs_name_and_slug' => 'The :locale version needs a name and a slug, or it must be left empty.',
        'category_slug_taken' => 'The slug :slug is already used by another category.',
        'tag_slug_taken' => 'The slug :slug is already used by another tag.',
    ],

    'messages' => [
        'created' => 'Post created.',
        'updated' => 'Post updated.',
        'deleted' => 'Post deleted.',
        'published' => 'Post published.',
        'unpublished' => 'Post unpublished.',
        'series_created' => 'Series created.',
        'series_updated' => 'Series updated.',
        'series_deleted' => 'Series deleted. Its posts are kept outside any series.',
        'series_reordered' => 'Order of the parts saved.',
        'category_created' => 'Category created.',
        'category_updated' => 'Category updated.',
        'category_deleted' => 'Category deleted. Its posts are kept.',
        'tag_created' => 'Tag created.',
        'tag_updated' => 'Tag updated.',
        'tag_deleted' => 'Tag deleted. Its posts are kept.',
    ],

    'public' => [
        'index_title' => 'Blog',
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
        'part_of' => 'Part :number of :total',
        'page_of' => 'Page :number of :total',
        'views' => '{0} No views|{1} :count view|[2,*] :count views',
    ],
];
