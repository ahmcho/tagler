<?php

namespace Tagler\Modules\Blog\Enums;

/**
 * Publication state of a post. A post is public only when it is Published or Scheduled and its publish date has
 * passed (see `Post::isLive()`).
 */
enum PostStatusEnum: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Scheduled = 'scheduled';
}
