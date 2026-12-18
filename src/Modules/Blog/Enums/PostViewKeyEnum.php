<?php

namespace Tagler\Modules\Blog\Enums;

/**
 * Request attribute and session keys that count post views.
 */
enum PostViewKeyEnum: string
{
    /** The controller puts the id of the post it served here. */
    case PostAttribute = 'blog.viewed_post_id';

    case SessionKey = 'blog.viewed_posts';

    case CountAttribute = 'blog.count_view';
}
