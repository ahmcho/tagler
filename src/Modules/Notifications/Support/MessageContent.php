<?php

namespace Tagler\Modules\Notifications\Support;

use Illuminate\Support\Str;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use Tagler\Modules\Media\Services\MediaUrlService;
use Tagler\Modules\Meta\Rules\SocialImageRule;
use Tagler\Modules\Notifications\Models\NotificationMessage;
use Tagler\Modules\Pages\Enums\BodyFormatEnum;
use Tagler\Modules\Pages\Support\MarkdownRenderer;

/**
 * The text and the image of a message for use outside the site. Each address has its host, because a mail program
 * does not know the site.
 */
final readonly class MessageContent
{
    public function __construct(
        private MarkdownRenderer $markdown,
        private MediaRepositoryContract $media,
        private MediaUrlService $mediaUrls,
    ) {}

    public function html(NotificationMessage $message): string
    {
        $html = $message->body_format === BodyFormatEnum::Markdown
            ? $this->markdown->render((string) $message->body)
            : (string) $message->body;
        $host = rtrim((string) config('app.url'), '/');

        return (string) preg_replace('~\b(src|href)="/(?!/)~i', '$1="'.$host.'/', $html);
    }

    public function text(NotificationMessage $message): string
    {
        $html = (string) preg_replace(['~<br\s*/?>~i', '~</(p|h[1-6]|li|blockquote|tr|div)>~i'], ["\n", "\n\n"], $this->html($message));
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);

        return Str::of($text)->replaceMatches('/\n{3,}/', "\n\n")->trim()->toString();
    }

    /**
     * Null also when the image was deleted or made private after the message was written.
     */
    public function imageUrl(NotificationMessage $message): ?string
    {
        $media = $message->image === null ? null : $this->media->findByUuid($message->image);

        return $media !== null && SocialImageRule::accepts($media) ? $this->mediaUrls->appPublicUrl($media) : null;
    }
}
