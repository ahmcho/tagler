<?php

namespace Tagler\Modules\Blog\Resources;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Tagler\Modules\Blog\Models\Post;
use Tagler\Modules\Pages\Enums\LocaleEnum;
use Tagler\Modules\Settings\Support\LocalDateFormatter;

/**
 * One part of a series on the series edit page, named in the default locale.
 *
 * @mixin Post
 */
class SeriesPartResource extends JsonResource
{
    public function __construct(Post $resource, private readonly CarbonInterface $now)
    {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->translationFor(LocaleEnum::default())->title ?? '#'.$this->id,
            'position' => $this->series_position,
            'status' => $this->status,
            'is_live' => $this->isLive($this->now),
            'publish_date' => transform($this->publishAt(), LocalDateFormatter::dateTime(...)),
        ];
    }
}
