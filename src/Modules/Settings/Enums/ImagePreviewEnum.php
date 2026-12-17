<?php

namespace Tagler\Modules\Settings\Enums;

/**
 * The largest image preview search engines may show in results. The value is the `max-image-preview` directive.
 */
enum ImagePreviewEnum: string
{
    case None = 'none';
    case Standard = 'standard';
    case Large = 'large';

    public function label(): string
    {
        return __("translations.settings.max_image_preview_options.{$this->value}");
    }
}
