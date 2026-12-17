<?php

namespace Tagler\Modules\Meta\Enums;

/**
 * The X (Twitter) card type. The value is the `twitter:card` content.
 */
enum TwitterCardEnum: string
{
    case Summary = 'summary';
    case SummaryLargeImage = 'summary_large_image';
}
