<?php

namespace Tagler\Modules\Blog\Enums;

/**
 * The shape of an embedded social media post. A theme takes the size of the iframe from it.
 */
enum SocialPostFormatEnum: string
{
    /** A 16:9 video player. */
    case Landscape = 'landscape';

    /** A vertical 9:16 video. Networks other than YouTube add their own text around it. */
    case Portrait = 'portrait';

    /** A card whose height depends on its content. */
    case Card = 'card';
}
