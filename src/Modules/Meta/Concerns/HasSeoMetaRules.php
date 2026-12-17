<?php

namespace Tagler\Modules\Meta\Concerns;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;
use Tagler\Modules\Media\Repositories\Contracts\MediaRepositoryContract;
use Tagler\Modules\Meta\Enums\TwitterCardEnum;
use Tagler\Modules\Meta\Rules\SocialImageRule;

/**
 * The meta rules for an owner's form request. The owner nests the meta under a prefix, for example
 * `translations.en.meta`, and calls `checkSeoMeta()` from its `after()` hook. Images arrive as media uuids.
 */
trait HasSeoMetaRules
{
    /**
     * Turns validated meta into column values. Image uuids become media ids.
     *
     * @param  array<string, mixed>  $meta
     * @return array<string, mixed>
     */
    public function seoMetaAttributes(array $meta): array
    {
        $media = app(MediaRepositoryContract::class);

        return [
            'seo_title' => $meta['seo_title'] ?? null,
            'seo_description' => $meta['seo_description'] ?? null,
            'og_title' => $meta['og_title'] ?? null,
            'og_description' => $meta['og_description'] ?? null,
            'og_image_id' => filled($meta['og_image'] ?? null) ? $media->findByUuid($meta['og_image'])?->id : null,
            'og_image_alt' => $meta['og_image_alt'] ?? null,
            'twitter_image_id' => filled($meta['twitter_image'] ?? null) ? $media->findByUuid($meta['twitter_image'])?->id : null,
            'twitter_title' => $meta['twitter_title'] ?? null,
            'twitter_description' => $meta['twitter_description'] ?? null,
            'twitter_card' => $meta['twitter_card'] ?? null,
            'keywords' => $meta['keywords'] ?? null,
            'canonical_url' => $meta['canonical_url'] ?? null,
            'noindex' => (bool) ($meta['noindex'] ?? false),
            'nofollow' => (bool) ($meta['nofollow'] ?? false),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function seoMetaRules(string $prefix): array
    {
        $image = ['nullable', 'string', new SocialImageRule];

        return [
            $prefix => ['sometimes', 'array'],
            "{$prefix}.seo_title" => ['nullable', 'string', 'max:255'],
            "{$prefix}.seo_description" => ['nullable', 'string', 'max:500'],
            "{$prefix}.og_title" => ['nullable', 'string', 'max:255'],
            "{$prefix}.og_description" => ['nullable', 'string', 'max:500'],
            "{$prefix}.og_image" => $image,
            "{$prefix}.og_image_alt" => ['nullable', 'string', 'max:420'],
            "{$prefix}.twitter_image" => $image,
            "{$prefix}.twitter_title" => ['nullable', 'string', 'max:255'],
            "{$prefix}.twitter_description" => ['nullable', 'string', 'max:500'],
            "{$prefix}.twitter_card" => ['nullable', Rule::enum(TwitterCardEnum::class)],
            "{$prefix}.keywords" => ['nullable', 'string', 'max:255'],
            "{$prefix}.canonical_url" => ['nullable', 'string', 'max:2048', 'url:'.implode(',', $this->canonicalSchemes())],
            "{$prefix}.noindex" => ['sometimes', 'boolean'],
            "{$prefix}.nofollow" => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Error messages name each meta field by its form label, not by its `translations.en.meta.field` path.
     *
     * @return array<string, string>
     */
    protected function seoMetaAttributeNames(string $prefix): array
    {
        $fields = [
            'seo_title', 'seo_description', 'og_title', 'og_description', 'og_image',
            'og_image_alt', 'twitter_image', 'twitter_title', 'twitter_description', 'twitter_card', 'keywords',
            'canonical_url', 'noindex', 'nofollow',
        ];

        $names = [];

        foreach ($fields as $field) {
            $names["{$prefix}.{$field}"] = __("meta.form.{$field}");
        }

        return $names;
    }

    /**
     * Google advises against a canonical URL on a page that is not indexed, so the two cannot be combined.
     */
    protected function checkSeoMeta(Validator $validator, string $prefix): void
    {
        if ($this->boolean("{$prefix}.noindex") && filled($this->input("{$prefix}.canonical_url"))) {
            $validator->errors()->add("{$prefix}.canonical_url", __('meta.validation.canonical_with_noindex'));
        }
    }

    /**
     * A canonical URL must use https. Plain http is allowed only when the app itself runs on http, for local work.
     *
     * @return list<string>
     */
    private function canonicalSchemes(): array
    {
        return str_starts_with((string) config('app.url'), 'http://') ? ['http', 'https'] : ['https'];
    }
}
